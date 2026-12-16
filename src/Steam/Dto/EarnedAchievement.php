<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class EarnedAchievement
{
    public function __construct(
        public bool $achieved,
        public ?string $api_name = null,
        public ?string $description = null,
        public ?string $name = null,
        public ?int $unlock_time = null,
    ) {
    }
}
