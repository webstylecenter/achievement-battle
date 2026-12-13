<?php

declare(strict_types=1);

namespace AchievementBattle\Api;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class SubscriptionRequest
{
    /** @param array<string,string> $keys */
    public function __construct(public string $endpoint, public array $keys)
    {
        if (
            strlen($endpoint) > 2048
            || !preg_match(
                '~^https://(?:fcm\.googleapis\.com|updates\.push\.services\.mozilla\.com|'
                . 'web\.push\.apple\.com|[a-z0-9-]+\.notify\.windows\.com)/[^\s\\\\]+$~D',
                $endpoint
            )
            || !is_string($keys['p256dh'] ?? null) || !preg_match('/^[\w-]{87}$/D', $keys['p256dh'])
            || !is_string($keys['auth'] ?? null) || !preg_match('/^[\w-]{22}$/D', $keys['auth'])
        ) {
            throw new BadRequestHttpException('Invalid push subscription.');
        }
    }
}
