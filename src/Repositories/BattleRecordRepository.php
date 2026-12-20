<?php

declare(strict_types=1);

namespace AchievementBattle\Repositories;

use AchievementBattle\Entity\BattleRecord;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<BattleRecord> */
final class BattleRecordRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BattleRecord::class);
    }

    /** @throws \Doctrine\DBAL\Exception */
    public function read(string $key, ?int $maxAgeSeconds = null): ?string
    {
        $record = $this->find($key);
        if ($record === null) {
            return null;
        }
        $this->getEntityManager()->detach($record);

        return $maxAgeSeconds !== null && time() - $record->modified > $maxAgeSeconds ? null : $record->payload;
    }

    /** @throws \Doctrine\DBAL\Exception */
    public function write(string $key, string $payload, ?int $modified = null): void
    {
        $record = $this->find($key) ?? new BattleRecord($key, time(), $payload);
        $record->modified = $modified ?? time();
        $record->payload = $payload;
        $this->getEntityManager()->persist($record);
        $this->getEntityManager()->flush();
        $this->getEntityManager()->detach($record);
    }

    /**
     * @return list<int>
     * @throws \Doctrine\DBAL\Exception
     */
    public function appIds(string $player): array
    {
        $prefix = 'achievements-' . $player . '-';
        $keys = $this->createQueryBuilder('r')
            ->select('r.key')
            ->where('r.key LIKE :prefix')
            ->setParameter('prefix', $prefix . '%')
            ->getQuery()->getSingleColumnResult();
        $ids = [];
        foreach ($keys as $key) {
            if (is_string($key) && str_starts_with($key, $prefix) && ctype_digit(substr($key, strlen($prefix)))) {
                $ids[] = (int) substr($key, strlen($prefix));
            }
        }
        sort($ids, SORT_NUMERIC);

        return $ids;
    }

    /** @throws \Doctrine\DBAL\Exception */
    public function signature(): string
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.key', 'r.modified')
            ->where('r.key LIKE :prefix')
            ->setParameter('prefix', 'achievements-%')
            ->orderBy('r.key')
            ->getQuery()->getArrayResult();

        return hash('sha256', serialize($rows));
    }

    /** @throws \Doctrine\DBAL\Exception */
    public function modifiedAt(string $key): ?int
    {
        $modified = $this->createQueryBuilder('r')
            ->select('r.modified')
            ->where('r.key = :key')
            ->setParameter('key', $key)
            ->getQuery()->getSingleColumnResult()[0] ?? null;

        return is_numeric($modified) ? (int) $modified : null;
    }

    /** @throws \Doctrine\DBAL\Exception */
    public function delete(string $key): void
    {
        $record = $this->find($key);
        if ($record !== null) {
            $this->getEntityManager()->remove($record);
            $this->getEntityManager()->flush();
        }
    }
}
