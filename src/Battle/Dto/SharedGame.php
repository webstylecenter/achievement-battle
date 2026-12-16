<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final class SharedGame
{
    public function __construct(
        public int $achievement_total,
        public string $image,
        public int $last_played,
        public string $name,
        /** @var array<string,GameProgress> */
        public array $players,
        public ?int $app_id = null,
        public ?string $icon = null,
        public ?string $winner = null,
    ) {
    }
}
