<?php

declare(strict_types=1);

use AchievementBattle\Battle\Dto\Competition;
use AchievementBattle\Battle\Dto\Month;
use AchievementBattle\Battle\Dto\Player;
use AchievementBattle\Battle\Dto\Snapshot;

use AchievementBattle\AppConfig;
use AchievementBattle\ConsoleAchievementService;

require dirname(__DIR__) . '/vendor/autoload.php';

$db = Doctrine\DBAL\DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
$db->executeStatement('CREATE TABLE battle_record (record_id TEXT PRIMARY KEY, payload TEXT, modified INTEGER)');
$db->executeStatement('CREATE TABLE battle_unlock (
    fingerprint TEXT PRIMARY KEY, player TEXT, platform TEXT, game_id TEXT, achievement TEXT, earned INTEGER
)');
$publisher = new AchievementBattle\Notification\Publisher($db, '', '', '', '', '');
$ledger = new AchievementBattle\Notification\UnlockLedger($db, $publisher);
$store = new AchievementBattle\CacheRepository($db, $ledger);
$service = new ConsoleAchievementService(new AppConfig(dirname(__DIR__)), $store);

$month = new DateTimeImmutable('first day of this month 00:00:00', new DateTimeZone('Europe/Amsterdam'));
$previous = $month->modify('-1 month');
$now = (new DateTimeImmutable('now', new DateTimeZone('Europe/Amsterdam')))->format(DATE_ATOM);
$prior = $previous->modify('+12 hours')->format(DATE_ATOM);
$import = [
    '_sync' => ['playstation' => [
        'peter' => $now,
        'florian' => $now,
    ]],
    'peter' => [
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
    'florian' => ['playstation' => []],
];

$store->write('console-achievements', $import);

$snapshot = new Snapshot(
    competition: new Competition('all_time'),
    monthly_competition: new Month($month->format(DATE_ATOM), $month->modify('+1 month')->format(DATE_ATOM)),
    monthly_history: [
        [
            'starts_at' => $previous->format(DATE_ATOM),
            'ends_at' => $month->format(DATE_ATOM),
            'players' => ['peter' => 0, 'florian' => 0],
        ],
    ],
    players: [
        new Player(
            key: 'peter',
            achievement_count: 10,
            lifetime_achievement_count: 10,
            completed_games: 0,
            lifetime_completed_games: 0,
            games_with_achievements: 1,
            monthly_achievement_count: 3,
            hours_played: 9,
            rare_achievements: [],
            recent_games: [],
        ),
        new Player(
            key: 'florian',
            achievement_count: 5,
            lifetime_achievement_count: 5,
            completed_games: 0,
            lifetime_completed_games: 0,
            games_with_achievements: 1,
            monthly_achievement_count: 1,
            hours_played: 6,
            rare_achievements: [],
            recent_games: [],
        ),
    ],
);

$result = $service->enrich($snapshot);
$laterBattle = clone $snapshot;
$laterBattle->players = array_map(static fn (Player $player): Player => clone $player, $snapshot->players);
$laterBattle->competition = new Competition('fixed', $month->modify('+1 month')->getTimestamp());
$filtered = $service->enrich($laterBattle);
$score = $filtered->players[0]->platform_scores['playstation'];

if ($score['achievement_count'] !== 0 || $score['unlock_days'] !== [] || $score['lifetime_achievement_count'] !== 1) {
    throw new RuntimeException('Pre-battle trophies should only count towards lifetime totals.');
}

if ($score['week_days'] !== [substr($now, 0, 10) => 1]) {
    throw new RuntimeException('Weekly trophies must use Dutch dates independently of the battle start.');
}

$peter = $result->players[0]->platform_scores;
$florian = $result->players[1]->platform_scores;

if (
    $peter['pc']['achievement_count'] !== 10
    || $peter['playstation']['achievement_count'] !== 1
    || $peter['playstation']['monthly_achievement_count'] !== 1
    || $peter['playstation']['lifetime_completed_games'] !== 1
    || $peter['playstation']['battle_points'] !== 25.0
    || count($peter['playstation']['recent_achievements']) !== 1
    || $peter['playstation']['recent_achievements'][0]['game_name'] !== 'A game'
    || $peter['playstation']['recent_achievements'][0]['description'] !== 'Test description'
    || $peter['playstation']['rare_count'] !== 1
    || array_sum($peter['playstation']['unlock_days']) !== 1
    || $florian['playstation']['imported'] !== true
    || array_key_exists('xbox', $peter)
    || array_key_exists('xbox', $result->platform_monthly_histories)
    || $result->platform_monthly_histories['playstation'][0]['players']['peter'] !== 0
    || $result->playstation_sync->stale !== false
) {
    throw new RuntimeException('PlayStation aggregation or legacy import support failed.');
}

$import['_sync']['playstation']['peter'] = $previous->format(DATE_ATOM);
$store->write('console-achievements', $import);
$stale = $service->enrich($snapshot);

if ($stale->playstation_sync->stale !== true) {
    throw new RuntimeException('Stale PlayStation account was not detected.');
}

unset($import['_sync']);
$store->write('console-achievements', $import, time() - 172800);
$legacy = $service->enrich($snapshot);

if ($legacy->playstation_sync->stale !== true) {
    throw new RuntimeException('Legacy import file age fallback failed.');
}

fwrite(STDOUT, "PlayStation achievement aggregation smoke test passed.\n");
