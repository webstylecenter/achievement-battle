<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Battle\Dto\Snapshot;

final readonly class SnapshotStore
{
    private const string KEY = 'battle-snapshot';

    public function __construct(private RecordStore $cache)
    {
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function load(): ?Snapshot
    {
        return $this->cache->read(self::KEY, Snapshot::class);
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     */
    public function save(Snapshot $snapshot): void
    {
        $this->cache->write(self::KEY, $snapshot);
    }
}
