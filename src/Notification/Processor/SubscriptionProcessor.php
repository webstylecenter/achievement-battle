<?php

declare(strict_types=1);

namespace AchievementBattle\Notification\Processor;

use AchievementBattle\Notification\Dto\Request\SubscriptionRequest;
use AchievementBattle\Notification\Dto\Response\SubscriptionResponse;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Doctrine\DBAL\Connection;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactory;

/** @implements ProcessorInterface<SubscriptionRequest, SubscriptionResponse> */
final readonly class SubscriptionProcessor implements ProcessorInterface
{
    public function __construct(
        private Connection $db,
        private RequestStack $requests,
        #[Autowire(service: 'limiter.subscriptions')] private RateLimiterFactory $limiter,
        #[Autowire('%env(VAPID_PUBLIC_KEY)%')] private string $key,
    ) {
    }

    /** @param SubscriptionRequest $data */
    #[Override]
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): SubscriptionResponse {
        $ip = $this->requests->getCurrentRequest()?->getClientIp();
        if (!$this->limiter->create($ip)->consume()->isAccepted()) {
            throw new TooManyRequestsHttpException();
        }
        if ($this->key === '') {
            throw new ServiceUnavailableHttpException();
        }

        $enabled = !$operation instanceof Delete;
        $this->db->transactional(function () use ($data, $enabled): void {
            $id = ['id' => hash('sha256', $data->endpoint)];
            $this->db->delete('push_subscription', $id);
            if ($enabled) {
                $this->db->insert('push_subscription', $id + [
                    'payload' => json_encode([
                        'endpoint' => $data->endpoint,
                        'keys' => $data->keys,
                        'contentEncoding' => 'aes128gcm',
                    ], JSON_THROW_ON_ERROR),
                ]);
            }
        });

        return new SubscriptionResponse($enabled);
    }
}
