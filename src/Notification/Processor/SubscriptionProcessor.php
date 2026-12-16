<?php

declare(strict_types=1);

namespace AchievementBattle\Notification\Processor;

use AchievementBattle\Notification\Dto\Request\SubscriptionRequest;
use AchievementBattle\Notification\Dto\Response\SubscriptionResponse;
use AchievementBattle\Repositories\PushSubscriptionRepository;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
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
        #[Autowire('%env(VAPID_PUBLIC_KEY)%')] private string $key,
        #[Autowire(service: 'limiter.subscriptions')] private RateLimiterFactory $limiter,
        private RequestStack $requests,
        private PushSubscriptionRepository $subscriptions,
    ) {
    }

    /**
     * @param SubscriptionRequest $data
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException
     */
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
        $id = hash('sha256', $data->endpoint);
        if ($enabled) {
            $this->subscriptions->subscribe($id, json_encode([
                'endpoint' => $data->endpoint,
                'keys' => $data->keys,
                'contentEncoding' => 'aes128gcm',
            ], JSON_THROW_ON_ERROR));
        } else {
            $this->subscriptions->unsubscribe($id);
        }

        return new SubscriptionResponse($enabled);
    }
}
