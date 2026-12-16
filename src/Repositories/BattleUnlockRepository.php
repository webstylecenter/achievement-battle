<?php

declare(strict_types=1);

namespace AchievementBattle\Repositories;

use AchievementBattle\Entity\BattleUnlock;
use AchievementBattle\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<BattleUnlock> */
final class BattleUnlockRepository extends ServiceEntityRepository
{
    /** @var list<BattleUnlock> */
    private array $pending = [];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BattleUnlock::class);
    }

    /**
     * @return array<string,true>
     * @throws \Doctrine\DBAL\Exception
     */
    public function fingerprints(string $gameId, string $platform, string $player): array
    {
        $rows = $this->createQueryBuilder('u')
            ->select('u.fingerprint')
            ->where('u.player = :player', 'u.platform = :platform', 'u.gameId = :game')
            ->setParameter('game', $gameId)
            ->setParameter('platform', $platform)
            ->setParameter('player', $player)
            ->getQuery()->getSingleColumnResult();

        return array_fill_keys(array_filter($rows, is_string(...)), true);
    }

    public function add(BattleUnlock $unlock): void
    {
        $this->getEntityManager()->persist($unlock);
        $this->pending[] = $unlock;
    }

    /** @throws \Doctrine\DBAL\Exception */
    public function save(): void
    {
        $this->getEntityManager()->flush();
        foreach ($this->pending as $unlock) {
            $this->getEntityManager()->detach($unlock);
        }
        $this->pending = [];
    }

    /**
     * @return iterable<int>
     * @throws \Doctrine\DBAL\Exception
     */
    public function unlockTimes(string $player): iterable
    {
        $rows = $this->createQueryBuilder('u')
            ->select('u.earned')
            ->leftJoin(Game::class, 'g', Join::WITH, 'g.id = u.gameId')
            ->where('u.player = :player', 'u.platform = :platform', 'u.earned <= :now')
            ->andWhere('g.id IS NULL OR g.ignored = false')
            ->setParameter('now', time())
            ->setParameter('platform', 'steam')
            ->setParameter('player', $player)
            ->getQuery()->toIterable([], AbstractQuery::HYDRATE_SCALAR);
        foreach ($rows as $row) {
            if (is_array($row) && is_numeric($row['earned'] ?? null)) {
                yield (int) $row['earned'];
            }
        }
    }
}
