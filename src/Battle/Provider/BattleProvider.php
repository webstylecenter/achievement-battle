<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Provider;

use AchievementBattle\Service\BattleCache;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Override;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;

/** @implements ProviderInterface<JsonResponse> */
final readonly class BattleProvider implements ProviderInterface
{
    public function __construct(private BattleCache $cache, private RequestStack $requests)
    {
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
    #[Override]
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): JsonResponse
    {
        $syncing = $this->cache->syncing();
        $entry = $this->cache->get();
        $response = JsonResponse::fromJsonString($entry->json);
        $response->headers->set('Cache-Control', 'private, no-cache, no-store, must-revalidate');
        if ($syncing) {
            $response->headers->set('X-Battle-Sync', 'running');
        }
        $response->setEtag($entry->etag, true);
        $request = $this->requests->getCurrentRequest();
        if ($request !== null) {
            $response->isNotModified($request);
        }

        return $response;
    }
}
