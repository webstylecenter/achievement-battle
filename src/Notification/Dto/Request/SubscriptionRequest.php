<?php

declare(strict_types=1);

namespace AchievementBattle\Notification\Dto\Request;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class SubscriptionRequest
{
    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function __construct(public string $endpoint, public KeysRequest $keys)
    {
        if (
            strlen($endpoint) > 2048
            || !preg_match(
                '~^https://(?:fcm\.googleapis\.com|updates\.push\.services\.mozilla\.com|'
                . 'web\.push\.apple\.com|[a-z0-9-]+\.notify\.windows\.com)/[^\s\\\\]+$~D',
                $endpoint
            )
            || !preg_match('/^[\w-]{87}$/D', $keys->p256dh)
            || !preg_match('/^[\w-]{22}$/D', $keys->auth)
        ) {
            throw new BadRequestHttpException('Invalid push subscription.');
        }
    }
}
