<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final class Achievement
{
    public function __construct(
        public string $name,
        public ?string $description = null,
        public ?string $game_image = null,
        public ?string $game_name = null,
        public ?float $percentage = null,
        public string $platform = 'pc',
        public ?int $unlock_time = null,
    ) {
    }
}
