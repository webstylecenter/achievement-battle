<?php

declare(strict_types=1);

use AchievementBattle\Battle\Dto\Player;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Battle\Dto\SteamSync;
use AchievementBattle\Service\PlaytimeHistory;
use AchievementBattle\Tests\TestDatabase;


require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/TestDatabase.php';

$history = new PlaytimeHistory((new TestDatabase())->store);

function snapshot(int $timestamp, int $minutes, int $achievements): Snapshot
{
    return new Snapshot(
        generated_at: gmdate(DATE_ATOM, $timestamp),
        players: [new Player(
            key: 'left',
            lifetime_achievement_count: $achievements,
            playtime_minutes: $minutes,
            steam_id: '123',
        )],
        sync: new SteamSync(complete: true),
    );
}

function check(?float $expected, Snapshot $result): void
{
    if (($result->players[0]->weekly_achievements_per_hour ?? null) !== $expected) {
        throw new RuntimeException('Unexpected weekly achievement rate.');
    }
}

$start = 1800000000;
check(null, $history->enrich(snapshot($start, 600, 20)));
check(null, $history->enrich(snapshot($start + 86400, 660, 22)));
check(2.5, $history->enrich(snapshot($start + 604800, 720, 25)));
check(null, $history->enrich(snapshot($start + 691200, 660, 22)));

echo "Playtime history smoke test passed.\n";
