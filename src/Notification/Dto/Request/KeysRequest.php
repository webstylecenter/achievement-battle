<?php

declare(strict_types=1);

namespace AchievementBattle\Notification\Dto\Request;

final readonly class KeysRequest
{
    public function __construct(
        public string $auth,
        public string $p256dh,
    ) {
    }
}
