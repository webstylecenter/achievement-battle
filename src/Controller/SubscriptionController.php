<?php

declare(strict_types=1);

namespace AchievementBattle\Controller;

use AchievementBattle\Api\SubscriptionRequest;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

final class SubscriptionController
{
    #[Route('/api/subscriptions', methods: ['POST', 'DELETE'], format: 'json')]
    public function __invoke(
        Request $request,
        #[MapRequestPayload(acceptFormat: 'json')] SubscriptionRequest $subscription,
        #[Autowire(service: 'limiter.subscriptions')] RateLimiterFactory $limiter,
        #[Autowire('%env(VAPID_PUBLIC_KEY)%')] string $key,
        Connection $db,
    ): JsonResponse {
        if (!$limiter->create($request->getClientIp())->consume()->isAccepted()) {
            throw new TooManyRequestsHttpException();
        }
        if ($key === '') {
            return new JsonResponse(['enabled' => false], 503);
        }
        $id = ['id' => hash('sha256', $subscription->endpoint)];
        $db->transactional(static function () use ($request, $db, $subscription, $id): void {
            $db->delete('push_subscription', $id);
            if ($request->isMethod('POST')) {
                $db->insert('push_subscription', $id + [
                    'payload' => json_encode([
                        'endpoint' => $subscription->endpoint,
                        'keys' => [
                            'p256dh' => $subscription->keys['p256dh'],
                            'auth' => $subscription->keys['auth'],
                        ],
                        'contentEncoding' => 'aes128gcm',
                    ], JSON_THROW_ON_ERROR),
                ]);
            }
        });

        return new JsonResponse(['enabled' => $request->isMethod('POST')]);
    }
}
