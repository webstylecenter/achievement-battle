<?php

declare(strict_types=1);

namespace AchievementBattle\Notification\Processor;

use AchievementBattle\Notification\Dto\Request\SubscriptionRequest;
use AchievementBattle\Notification\Dto\Response\SubscriptionResponse;
use AchievementBattle\Repositories\PushSubscriptionRepository;
use AchievementBattle\Service\EditGuard;
use AchievementBattle\Service\Publisher;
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
        private EditGuard $guard,
        #[Autowire('%env(VAPID_PUBLIC_KEY)%')] private string $key,
        #[Autowire(service: 'limiter.subscriptions')] private RateLimiterFactory $limiter,
        private Publisher $publisher,
        private RequestStack $requests,
        private PushSubscriptionRepository $subscriptions,
    ) {
    }

    /**
     * @param SubscriptionRequest $data
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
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
        $test = $operation->getName() === 'admin_push_test';
        if ($test) {
            $this->guard->check();
        }
        $ip = $this->requests->getCurrentRequest()?->getClientIp();
        if (!$this->limiter->create($ip)->consume()->isAccepted()) {
            throw new TooManyRequestsHttpException();
        }
        if ($this->key === '') {
            throw new ServiceUnavailableHttpException();
        }

        if ($test) {
            $this->publisher->test($data);

            return new SubscriptionResponse(true);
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
