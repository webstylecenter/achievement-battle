<?php

declare(strict_types=1);

namespace AchievementBattle\Entity;

use AchievementBattle\Repositories\PushSubscriptionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PushSubscriptionRepository::class)]
#[ORM\Table(name: 'push_subscription')]
class PushSubscription
{
    public function __construct(
        #[ORM\Id, ORM\Column(length: 64, options: ['fixed' => true])]
        public readonly string $id,
        #[ORM\Column(type: 'text', length: 65535)]
        public string $payload,
    ) {
    }
}
