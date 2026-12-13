<?php

declare(strict_types=1);

namespace AchievementBattle\Notification\Dto\Request;

final readonly class KeysRequest
{
    public function __construct(
        public string $p256dh,
        public string $auth,
    ) {
    }
}
