<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final class RecentGame
{
    public function __construct(
        public string $name,
        public ?int $app_id = null,
        public ?float $hours = null,
        public ?string $icon = null,
        public ?string $image = null,
        public ?int $last_played = null,
        public string $platform = 'pc',
    ) {
    }
}
