<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Entity\PushSubscription;
use AchievementBattle\Notification\Dto\Request\SubscriptionRequest;
use AchievementBattle\Notification\Dto\Unlock;
use AchievementBattle\Repositories\PushSubscriptionRepository;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mercure\Hub;
use Symfony\Component\Mercure\Jwt\StaticTokenProvider;
use Symfony\Component\Mercure\Update;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

final class Publisher
{
    /** @var list<Unlock> */
    private array $pending = [];

    public function __construct(
        #[Autowire('%env(VAPID_PRIVATE_KEY)%')] private readonly string $privateKey,
        #[Autowire('%env(VAPID_PUBLIC_KEY)%')] private readonly string $publicKey,
        #[Autowire('%env(VAPID_SUBJECT)%')] private readonly string $subject,
        private readonly PushSubscriptionRepository $subscriptions,
        #[Autowire('%env(MERCURE_JWT)%')] private readonly string $token,
        #[Autowire('%env(MERCURE_URL)%')] private readonly string $url,
        private readonly ?HttpClientInterface $http = null,
    ) {
    }

    public function queue(Unlock $unlock): void
    {
        $this->pending[] = $unlock;
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     */
    public function flush(): void
    {
        $pending = $this->pending;
        $this->pending = [];
        foreach ($pending as $unlock) {
            $this->publish($unlock);
        }
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     */
    private function publish(Unlock $unlock): void
    {
        $message = json_encode($unlock, JSON_THROW_ON_ERROR);
        if ($this->url !== '') {
            try {
                $hub = new Hub($this->url, new StaticTokenProvider($this->token), httpClient: $this->http);
                $hub->publish(new Update('urn:battle:achievements', $message));
            } catch (Throwable $e) {
                error_log('Mercure publication failed: ' . $e::class);
            }
        }

        if ($this->privateKey === '') {
            return;
        }

        foreach ($this->subscriptions->recipients() as $row) {
            $this->send($message, $row);
        }
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException
     */
    public function test(SubscriptionRequest $request): void
    {
        $row = $this->subscriptions->find(hash('sha256', $request->endpoint));
        $stored = $row === null ? null : json_decode($row->payload, true);
        if (
            $row === null || !is_array($stored) || ($stored['endpoint'] ?? null) !== $request->endpoint
            || !is_array($stored['keys'] ?? null)
            || ($stored['keys']['auth'] ?? null) !== $request->keys->auth
            || ($stored['keys']['p256dh'] ?? null) !== $request->keys->p256dh
        ) {
            throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
        }
        if ($this->privateKey === '' || $this->publicKey === '' || $this->subject === '') {
            throw new \Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException();
        }
        if (!$this->send('{"test":true,"player":"Achievement Battle","achievement":"Test","game":"Web Push"}', $row)) {
            throw new \Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException();
        }
    }

    private function send(string $message, PushSubscription $row): bool
    {
        try {
            $subscription = json_decode($row->payload, true);
            if (!is_array($subscription)) {
                return false;
            }
            $push = new WebPush(['VAPID' => [
                'subject' => $this->subject,
                'publicKey' => $this->publicKey,
                'privateKey' => $this->privateKey,
            ]], ['TTL' => 3600], 5, ['allow_redirects' => false]);
            $report = $push->sendOneNotification(Subscription::create($subscription), $message);
            if ($report->isSuccess()) {
                return true;
            }
            if ($report->isSubscriptionExpired()) {
                $this->subscriptions->unsubscribe($row->id);
            }
            error_log('Push delivery failed.');
        } catch (Throwable $e) {
            error_log('Push delivery failed: ' . $e::class);
        }

        return false;
    }
}
