<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto\Response;

final readonly class PortraitResponse
{
    public function __construct(
        public string $key,
        public string $name,
        public string $url,
    ) {
    }
}
