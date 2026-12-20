<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class SteamResult
{
    public function __construct(
        public string $body,
        public int $status,
    ) {
    }
}
