<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class SteamAchievement
{
    public function __construct(
        public ?int $achieved = null,
        public ?string $apiname = null,
        public ?string $description = null,
        public ?string $name = null,
        public ?int $unlocktime = null,
    ) {
    }
}
