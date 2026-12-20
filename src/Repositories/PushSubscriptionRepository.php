<?php

declare(strict_types=1);

namespace AchievementBattle\Repositories;

use AchievementBattle\Entity\PushSubscription;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PushSubscription> */
final class PushSubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PushSubscription::class);
    }

    /**
     * @return list<PushSubscription>
     * @throws \Doctrine\DBAL\Exception
     */
    public function recipients(): array
    {
        return $this->findAll();
    }

    /** @throws \Doctrine\DBAL\Exception */
    public function subscribe(string $id, string $payload): void
    {
        $subscription = $this->find($id) ?? new PushSubscription($id, $payload);
        $subscription->payload = $payload;
        $this->getEntityManager()->persist($subscription);
        $this->getEntityManager()->flush();
    }

    /** @throws \Doctrine\DBAL\Exception */
    public function unsubscribe(string $id): void
    {
        $subscription = $this->find($id);
        if ($subscription !== null) {
            $this->getEntityManager()->remove($subscription);
            $this->getEntityManager()->flush();
        }
    }
}
