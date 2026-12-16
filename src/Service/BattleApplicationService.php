<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Battle\Dto\Snapshot;

final class BattleApplicationService
{
    public function __construct(
        private readonly IncrementalBattleService $battle,
        private readonly HistoricalAchievementService $historical,
        private readonly PlaytimeHistory $playtime,
        private readonly SnapshotStore $store,
    ) {
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function cachedSnapshot(): ?Snapshot
    {
        $snapshot = $this->store->load();

        if ($snapshot === null || $this->hasHistoricalTotals($snapshot)) {
            return $snapshot;
        }

        return $this->historical->enrich($snapshot);
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    public function refresh(): Snapshot
    {
        $snapshot = $this->historical->enrich($this->battle->refresh());
        $snapshot = $this->playtime->enrich($snapshot);
        $this->store->save($snapshot);

        return $snapshot;
    }

    /**
     * @throws \JsonException
     */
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
