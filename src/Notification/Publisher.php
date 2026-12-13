<?php

declare(strict_types=1);

namespace AchievementBattle\Notification;

use Doctrine\DBAL\Connection;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mercure\Hub;
use Symfony\Component\Mercure\Jwt\StaticTokenProvider;
use Symfony\Component\Mercure\Update;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

final readonly class Publisher
{
    public function __construct(
        private Connection $db,
        #[Autowire('%env(MERCURE_URL)%')] private string $url,
        #[Autowire('%env(MERCURE_JWT)%')] private string $token,
        #[Autowire('%env(VAPID_PUBLIC_KEY)%')] private string $publicKey,
        #[Autowire('%env(VAPID_PRIVATE_KEY)%')] private string $privateKey,
        #[Autowire('%env(VAPID_SUBJECT)%')] private string $subject,
        private ?HttpClientInterface $http = null,
    ) {
    }

    public function publish(string $player, string $achievement, string $game): void
    {
        $message = json_encode(compact('player', 'achievement', 'game'), JSON_THROW_ON_ERROR);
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

        foreach ($this->db->fetchAllKeyValue('SELECT id,payload FROM push_subscription') as $id => $payload) {
            try {
                $subscription = is_string($payload) ? json_decode($payload, true) : null;
                if (!is_array($subscription)) {
                    continue;
                }
                $push = new WebPush(['VAPID' => [
                    'subject' => $this->subject,
                    'publicKey' => $this->publicKey,
                    'privateKey' => $this->privateKey,
                ]], ['TTL' => 3600], 5, ['allow_redirects' => false]);
                $report = $push->sendOneNotification(Subscription::create($subscription), $message);
                if ($report->isSubscriptionExpired()) {
                    $this->db->delete('push_subscription', ['id' => $id]);
                } elseif (!$report->isSuccess()) {
                    error_log('Push delivery failed.');
                }
            } catch (Throwable $e) {
                error_log('Push delivery failed: ' . $e::class);
            }
        }
    }
}
