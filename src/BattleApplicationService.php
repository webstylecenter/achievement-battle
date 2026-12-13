<?php

declare(strict_types=1);

namespace AchievementBattle;

use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Battle\SnapshotStore;

final class BattleApplicationService
{
    public function __construct(
        private readonly IncrementalBattleService $battle,
        private readonly HistoricalAchievementService $historical,
        private readonly SnapshotStore $store,
        private readonly PlaytimeHistory $playtime,
    ) {
    }

    public function cachedSnapshot(): ?Snapshot
    {
        $snapshot = $this->store->load();

        if ($snapshot === null || $this->hasHistoricalTotals($snapshot)) {
            return $snapshot;
        }

        return $this->historical->enrich($snapshot);
    }

    public function refresh(): Snapshot
    {
        $snapshot = $this->historical->enrich($this->battle->refresh());
        $snapshot = $this->playtime->enrich($snapshot);
        $this->store->save($snapshot);

        return $snapshot;
    }

    private function hasHistoricalTotals(Snapshot $snapshot): bool
    {
        $players = $snapshot->players;

        if (
            ($snapshot->score_signature ?? null) !== $this->historical->scoreSignature()
            || count($players) !== 2
        ) {
            return false;
        }

        foreach ($players as $player) {
            if ($player->battle_points === null || $player->rare_count === null) {
                return false;
            }
        }

        return true;
    }
}
