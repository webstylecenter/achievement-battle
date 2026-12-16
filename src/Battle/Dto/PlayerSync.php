<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class PlayerSync
{
    public function __construct(
        public int $missing_games = 0,
        public int $pending_games = 0,
    ) {
    }
}
