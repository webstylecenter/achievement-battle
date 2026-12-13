<?php

declare(strict_types=1);

namespace AchievementBattle\Shared\Dto\Response;

final readonly class StatusResponse
{
    public function __construct(
        public bool $saved = true,
    ) {
    }
}
