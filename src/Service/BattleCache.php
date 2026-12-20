<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Battle\Dto\CachedBattle;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\LockInterface;
use Symfony\Component\Serializer\SerializerInterface;

final readonly class BattleCache
{
    private const string SYNC = 'battle.sync.running';
    private const string KEY = 'battle.response.v2';

    /** @param Closure(): BattleView $view */
    public function __construct(
        private LockFactory $locks,
        #[Autowire(service: 'cache.app')] private CacheItemPoolInterface $pool,
        private SerializerInterface $serializer,
        #[AutowireServiceClosure(BattleView::class)] private Closure $view,
    ) {
    }

    /** @throws \Psr\Cache\InvalidArgumentException */
    public function markSync(bool $running): void
    {
        if ($running) {
            $this->pool->save($this->pool->getItem(self::SYNC)->set(true)->expiresAfter(3600));
        } else {
            $this->pool->deleteItem(self::SYNC);
        }
    }

    /** @throws \Psr\Cache\InvalidArgumentException */
    public function syncing(): bool
    {
        return $this->pool->hasItem(self::SYNC);
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws \Symfony\Component\Lock\Exception\LockAcquiringException
     * @throws \Symfony\Component\Lock\Exception\LockConflictedException
     */
    public function get(bool $refresh = false): CachedBattle
    {
        if (!$refresh) {
            $cached = $this->pool->getItem(self::KEY)->get();
            if ($cached instanceof CachedBattle) {
                return $cached;
            }
        }

        // Keep the last complete response available while a single writer rebuilds it.
        $lock = $this->lock();
        $item = $this->pool->getItem(self::KEY);
        $cached = $item->get();
        if (!$refresh && $cached instanceof CachedBattle) {
            return $cached;
        }

        $midnight = new DateTimeImmutable('tomorrow', new DateTimeZone('Europe/Amsterdam'));
        $response = ($this->view)()->build();
        $sync = $response->snapshot->playstation_sync;
        $expires = min(time() + 3600, $midnight->getTimestamp());
        if ($sync !== null && !$sync->stale && $sync->last_success_at !== null) {
            $expires = min($expires, (new DateTimeImmutable($sync->last_success_at))->getTimestamp() + 86401);
        }

        $entry = new CachedBattle($this->serializer->serialize($response, 'json'));
        $item->set($entry)->expiresAt($midnight->setTimestamp($expires));
        if (!$this->pool->save($item)) {
            $this->pool->deleteItem(self::KEY);
            throw new \RuntimeException('Cannot write the dashboard cache. Check cache.app permissions.');
        }

        return $entry;
    }

    /**
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws \Symfony\Component\Lock\Exception\LockAcquiringException
     * @throws \Symfony\Component\Lock\Exception\LockConflictedException
     * @throws \RuntimeException
     */
    public function invalidate(): void
    {
        $lock = $this->lock();
        if (!$this->pool->deleteItem(self::KEY)) {
            throw new \RuntimeException('Cannot invalidate the dashboard cache.');
        }
    }

    /**
     * @throws \Symfony\Component\Lock\Exception\LockAcquiringException
     * @throws \Symfony\Component\Lock\Exception\LockConflictedException
     */
    private function lock(): LockInterface
    {
        $lock = $this->locks->createLock(self::KEY);
        $lock->acquire(true);

        return $lock;
    }
}
