<?php

declare(strict_types=1);

use AchievementBattle\Battle\Dto\Competition;
use AchievementBattle\Battle\Dto\PeriodWindow;
use AchievementBattle\Battle\Dto\Player;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Service\AppConfig;
use AchievementBattle\Service\ConsoleAchievementService;
use AchievementBattle\Tests\TestDatabase;


require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/TestDatabase.php';

$store = (new TestDatabase())->store;
$service = new ConsoleAchievementService($store, new AppConfig(dirname(__DIR__)));

$month = new DateTimeImmutable('first day of this month 00:00:00', new DateTimeZone('Europe/Amsterdam'));
$previous = $month->modify('-1 month');
$now = (new DateTimeImmutable('now', new DateTimeZone('Europe/Amsterdam')))->format(DATE_ATOM);
$prior = $previous->modify('+12 hours')->format(DATE_ATOM);
$import = [
    '_sync' => ['playstation' => [
        'left' => $now,
        'right' => $now,
    ]],
    'left' => [
        // Legacy production files can still contain Xbox data, but it must not affect scores.
        'xbox' => [
            ['id' => 'legacy-xbox', 'total' => 1, 'achievements' => [['id' => 'ignored']]],
        ],
        'playstation' => [
            [
                'id' => 'same-game',
                'name' => 'A game',
                'total' => 1,
                'achievements' => [
                    ['id' => 'same-achievement', 'unlocked_at' => $now, 'rarity_percentage' => 10, 'description' => 'Test description'],
                    ['id' => 'same-achievement', 'unlocked_at' => $now, 'rarity_percentage' => 10],
                ],
            ],
        ],
    ],
    'right' => ['playstation' => []],
];

$store->import(json_encode($import, JSON_THROW_ON_ERROR), 'console-achievements');

$snapshot = new Snapshot(
    competition: new Competition('all_time'),
    period_competition: new PeriodWindow($month->modify('+1 month')->getTimestamp(), $month->getTimestamp()),
    period_history: [
        new AchievementBattle\Battle\Dto\PeriodScore(
            $month->getTimestamp(),
            ['left' => 0, 'right' => 0],
            $previous->getTimestamp(),
        ),
    ],
    players: [
        new Player(
            achievement_count: 10,
            completed_games: 0,
            games_with_achievements: 1,
            hours_played: 9,
            key: 'left',
            lifetime_achievement_count: 10,
            lifetime_completed_games: 0,
            period_achievement_count: 3,
            rare_achievements: [],
            recent_games: [],
        ),
        new Player(
            achievement_count: 5,
            completed_games: 0,
            games_with_achievements: 1,
            hours_played: 6,
            key: 'right',
            lifetime_achievement_count: 5,
            lifetime_completed_games: 0,
            period_achievement_count: 1,
            rare_achievements: [],
            recent_games: [],
        ),
    ],
);

$result = $service->enrich($snapshot);
$laterBattle = clone $snapshot;
$laterBattle->players = array_map(static fn (Player $player): Player => clone $player, $snapshot->players);
$laterBattle->competition = new Competition(mode: 'fixed', timestamp: $month->modify('+1 month')->getTimestamp());
$filtered = $service->enrich($laterBattle);
$score = $filtered->players[0]->platform_scores['playstation'];

if ($score->achievement_count !== 0 || $score->unlock_days !== [] || $score->lifetime_achievement_count !== 1) {
    throw new RuntimeException('Pre-battle trophies should only count towards lifetime totals.');
}

if ($score->week_days !== [substr($now, 0, 10) => 1]) {
    throw new RuntimeException('Weekly trophies must use Dutch dates independently of the battle start.');
}

$left = $result->players[0]->platform_scores;
$right = $result->players[1]->platform_scores;

if (
    $left['pc']->achievement_count !== 10
    || $left['playstation']->achievement_count !== 1
    || $left['playstation']->period_achievement_count !== 1
    || $left['playstation']->lifetime_completed_games !== 1
    || $left['playstation']->battle_points !== 25.0
    || count($left['playstation']->recent_achievements) !== 1
    || $left['playstation']->recent_achievements[0]->game_name !== 'A game'
    || $left['playstation']->recent_achievements[0]->description !== 'Test description'
    || $left['playstation']->rare_count !== 1
    || array_sum($left['playstation']->unlock_days) !== 1
    || $right['playstation']->imported !== true
    || array_key_exists('xbox', $left)
    || array_key_exists('xbox', $result->platform_period_histories)
    || $result->platform_period_histories['playstation'][0]->players['left'] !== 0
    || $result->playstation_sync->stale !== false
) {
    throw new RuntimeException('PlayStation aggregation or legacy import support failed.');
}

$import['_sync']['playstation']['left'] = $previous->format(DATE_ATOM);
$store->import(json_encode($import, JSON_THROW_ON_ERROR), 'console-achievements');
$stale = $service->enrich($snapshot);

if ($stale->playstation_sync->stale !== true) {
    throw new RuntimeException('Stale PlayStation account was not detected.');
}

unset($import['_sync']);
$store->import(json_encode($import, JSON_THROW_ON_ERROR), 'console-achievements', time() - 172800);
$legacy = $service->enrich($snapshot);

if ($legacy->playstation_sync->stale !== true) {
    throw new RuntimeException('Legacy import file age fallback failed.');
}

fwrite(STDOUT, "PlayStation achievement aggregation smoke test passed.\n");
