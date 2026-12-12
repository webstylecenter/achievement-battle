<?php

declare(strict_types=1);

use AchievementBattle\CacheRepository;
use AchievementBattle\PlaytimeHistory;

require_once __DIR__ . '/../src/JsonRecord.php';
require_once __DIR__ . '/../src/CacheRepository.php';
require_once __DIR__ . '/../src/PlaytimeHistory.php';

$directory = sys_get_temp_dir() . '/achievement-playtime-' . bin2hex(random_bytes(8));
$history = new PlaytimeHistory(new CacheRepository($directory));

function snapshot(int $timestamp, int $minutes, int $achievements): array
{
    return [
        'generated_at' => gmdate(DATE_ATOM, $timestamp),
        'sync' => ['complete' => true],
        'players' => [[
            'steam_id' => '123',
            'playtime_minutes' => $minutes,
            'lifetime_achievement_count' => $achievements,
        ]],
    ];
}

function check(mixed $expected, array $result): void
{
    if (($result['players'][0]['weekly_achievements_per_hour'] ?? null) !== $expected) {
        throw new RuntimeException('Unexpected weekly achievement rate.');
    }
}

try {
    $start = 1800000000;
    check(null, $history->enrich(snapshot($start, 600, 20)));
    check(null, $history->enrich(snapshot($start + 86400, 660, 22)));
    check(2.5, $history->enrich(snapshot($start + 604800, 720, 25)));
    check(null, $history->enrich(snapshot($start + 691200, 660, 22)));
} finally {
    foreach (glob($directory . '/*.json') ?: [] as $file) {
        unlink($file);
    }

    rmdir($directory);
}

echo "Playtime history smoke test passed.\n";
