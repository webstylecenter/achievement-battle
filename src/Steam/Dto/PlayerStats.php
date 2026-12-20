<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class PlayerStats
{
    public function __construct(
        /** @var list<SteamAchievement> */
        public array $achievements = [],
        public ?string $error = null,
        public bool $success = false,
    ) {
    }
}
