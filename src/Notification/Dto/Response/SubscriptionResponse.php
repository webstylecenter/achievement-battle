<?php

declare(strict_types=1);

namespace AchievementBattle\Notification\Dto\Response;

final readonly class SubscriptionResponse
{
    public function __construct(
        public bool $enabled,
    ) {
    }
}
