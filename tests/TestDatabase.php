<?php

declare(strict_types=1);

namespace AchievementBattle\Tests;

use AchievementBattle\Kernel;
use AchievementBattle\Repositories\BattleUnlockRepository;
use AchievementBattle\Repositories\GameRepository;
use AchievementBattle\Repositories\PushSubscriptionRepository;
use AchievementBattle\Service\RecordStore;
use Doctrine\ORM\Tools\SchemaTool;
use Psr\Container\ContainerInterface;


final readonly class TestDatabase
{
    public ContainerInterface $container;
    public GameRepository $games;
    public RecordStore $store;
    public PushSubscriptionRepository $subscriptions;
    public BattleUnlockRepository $unlocks;

    public function __construct()
    {
        foreach ([
            'APP_SECRET' => 'test-only',
            'DATABASE_URL' => 'sqlite:///:memory:',
            'MERCURE_URL' => '',
            'MERCURE_PUBLIC_URL' => '',
            'MERCURE_JWT' => '',
            'VAPID_PRIVATE_KEY' => '',
            'VAPID_PUBLIC_KEY' => '',
            'VAPID_SUBJECT' => '',
        ] as $key => $value) {
            $_SERVER[$key] = $_ENV[$key] = $value;
        }
        $kernel = new Kernel('test', false);
        $kernel->boot();
        $this->container = $kernel->getContainer()->get('test.service_container');
        $manager = $this->container->get('doctrine')->getManager();
        (new SchemaTool($manager))->createSchema($manager->getMetadataFactory()->getAllMetadata());
        $this->games = $this->container->get(GameRepository::class);
        $this->store = $this->container->get(RecordStore::class);
        $this->subscriptions = $this->container->get(PushSubscriptionRepository::class);
        $this->unlocks = $this->container->get(BattleUnlockRepository::class);
    }
}
