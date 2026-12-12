<?php

declare(strict_types=1);

use AchievementBattle\AppConfig;
use AchievementBattle\ConsoleAchievementService;

require_once dirname(__DIR__) . '/src/AchievementPoints.php';
require_once dirname(__DIR__) . '/src/AppConfig.php';
require_once dirname(__DIR__) . '/src/ConsoleAchievementService.php';

$directory = sys_get_temp_dir() . '/achievement-battle-test-' . bin2hex(random_bytes(8));

if (!mkdir($directory . '/config', 0700, true) || !mkdir($directory . '/var/import', 0700, true)) {
    throw new RuntimeException('Unable to create test directory.');
}

try {
    file_put_contents(
        $directory . '/config/config.php',
        <<<'PHP'
<?php

return [
    'players' => [
        ['key' => 'peter', 'display_name' => 'Peter', 'profile' => 'a', 'profile_type' => 'steamid', 'fighter_image' => ''],
        ['key' => 'florian', 'display_name' => 'Florian', 'profile' => 'b', 'profile_type' => 'steamid', 'fighter_image' => ''],
    ],
];
PHP,
    );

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

    file_put_contents(
        $directory . '/var/import/console-achievements.json',
        json_encode($import, JSON_THROW_ON_ERROR),
    );

    $snapshot = [
        'competition' => ['mode' => 'all_time', 'timestamp' => null],
        'monthly_competition' => [
            'starts_at' => $month->format(DATE_ATOM),
            'ends_at' => $month->modify('+1 month')->format(DATE_ATOM),
        ],
        'monthly_history' => [
            [
                'starts_at' => $previous->format(DATE_ATOM),
                'ends_at' => $month->format(DATE_ATOM),
                'players' => ['peter' => 0, 'florian' => 0],
            ],
        ],
        'players' => [
            [
                'key' => 'peter',
                'achievement_count' => 10,
                'lifetime_achievement_count' => 10,
                'completed_games' => 0,
                'lifetime_completed_games' => 0,
                'games_with_achievements' => 1,
                'monthly_achievement_count' => 3,
                'hours_played' => 9,
                'rare_achievements' => [],
                'recent_games' => [],
            ],
            [
                'key' => 'florian',
                'achievement_count' => 5,
                'lifetime_achievement_count' => 5,
                'completed_games' => 0,
                'lifetime_completed_games' => 0,
                'games_with_achievements' => 1,
                'monthly_achievement_count' => 1,
                'hours_played' => 6,
                'rare_achievements' => [],
                'recent_games' => [],
            ],
        ],
    ];

    $result = (new ConsoleAchievementService(new AppConfig($directory)))->enrich($snapshot);
    $laterBattle = $snapshot;
    $laterBattle['competition'] = ['mode' => 'fixed', 'timestamp' => $month->modify('+1 month')->getTimestamp()];
    $filtered = (new ConsoleAchievementService(new AppConfig($directory)))->enrich($laterBattle);
    $score = $filtered['players'][0]['platform_scores']['playstation'];

    if ($score['achievement_count'] !== 0 || $score['unlock_days'] !== [] || $score['lifetime_achievement_count'] !== 1) {
        throw new RuntimeException('Pre-battle trophies should only count towards lifetime totals.');
    }

    if ($score['week_days'] !== [substr($now, 0, 10) => 1]) {
        throw new RuntimeException('Weekly trophies must use Dutch dates independently of the battle start.');
    }

    $peter = $result['players'][0]['platform_scores'];
    $florian = $result['players'][1]['platform_scores'];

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
        || array_key_exists('xbox', $result['platform_monthly_histories'])
        || $result['platform_monthly_histories']['playstation'][0]['players']['peter'] !== 0
        || $result['playstation_sync']['stale'] !== false
    ) {
        throw new RuntimeException('PlayStation aggregation or legacy import support failed.');
    }

    $import['_sync']['playstation']['peter'] = $previous->format(DATE_ATOM);
    file_put_contents(
        $directory . '/var/import/console-achievements.json',
        json_encode($import, JSON_THROW_ON_ERROR),
    );
    $stale = (new ConsoleAchievementService(new AppConfig($directory)))->enrich($snapshot);

    if ($stale['playstation_sync']['stale'] !== true) {
        throw new RuntimeException('Stale PlayStation account was not detected.');
    }

    unset($import['_sync']);
    file_put_contents(
        $directory . '/var/import/console-achievements.json',
        json_encode($import, JSON_THROW_ON_ERROR),
    );
    touch($directory . '/var/import/console-achievements.json', time() - 172800);
    clearstatcache(true, $directory . '/var/import/console-achievements.json');
    $legacy = (new ConsoleAchievementService(new AppConfig($directory)))->enrich($snapshot);

    if ($legacy['playstation_sync']['stale'] !== true) {
        throw new RuntimeException('Legacy import file age fallback failed.');
    }

    fwrite(STDOUT, "PlayStation achievement aggregation smoke test passed.\n");
} finally {
    @unlink($directory . '/var/import/console-achievements.json');
    @unlink($directory . '/config/config.php');
    @rmdir($directory . '/var/import');
    @rmdir($directory . '/var');
    @rmdir($directory . '/config');
    @rmdir($directory);
}
