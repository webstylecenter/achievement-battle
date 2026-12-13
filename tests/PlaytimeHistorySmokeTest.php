<?php

declare(strict_types=1);

use AchievementBattle\Battle\Dto\Player;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Battle\Dto\SteamSync;

use AchievementBattle\CacheRepository;
use AchievementBattle\PlaytimeHistory;

require dirname(__DIR__) . '/vendor/autoload.php';

$db = Doctrine\DBAL\DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
$db->executeStatement('CREATE TABLE battle_record (record_id TEXT PRIMARY KEY, payload TEXT, modified INTEGER)');
$publisher = new AchievementBattle\Notification\Publisher($db, '', '', '', '', '');
$ledger = new AchievementBattle\Notification\UnlockLedger($db, $publisher);
$history = new PlaytimeHistory(new CacheRepository($db, $ledger));

function snapshot(int $timestamp, int $minutes, int $achievements): Snapshot
{
    return new Snapshot(
        generated_at: gmdate(DATE_ATOM, $timestamp),
        sync: new SteamSync(complete: true),
        players: [new Player(
            key: 'peter',
            steam_id: '123',
            playtime_minutes: $minutes,
            lifetime_achievement_count: $achievements,
        )],
    );
}

function check(mixed $expected, Snapshot $result): void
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
