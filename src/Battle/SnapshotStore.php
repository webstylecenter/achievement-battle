<?php

declare(strict_types=1);

namespace AchievementBattle\Battle;

use AchievementBattle\Battle\Dto\Player;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\CacheRepository;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final readonly class SnapshotStore
{
    private const string KEY = 'battle-snapshot';

    public function __construct(
        private CacheRepository $cache,
        private DenormalizerInterface $denormalizer,
    ) {
    }

    public function load(): ?Snapshot
    {
        $record = $this->cache->read(self::KEY);

        if ($record === null || !is_array($record['players'] ?? null)) {
            return null;
        }

        $players = $record['players'];
        $record['players'] = [];
        $snapshot = $this->denormalizer->denormalize($record, Snapshot::class, 'json');
        foreach ($players as $player) {
            $snapshot->players[] = $this->denormalizer->denormalize($player, Player::class, 'json');
        }

        return $snapshot;
    }

    public function save(Snapshot $snapshot): void
    {
        $this->cache->write(self::KEY, [
            'generated_at' => $snapshot->generated_at,
            'players' => $snapshot->players,
            'sync' => $snapshot->sync,
            'competition' => $snapshot->competition,
            'shared_games' => $snapshot->shared_games,
            'excluded_games' => $snapshot->excluded_games,
            'score_signature' => $snapshot->score_signature,
        ]);
    }
}
