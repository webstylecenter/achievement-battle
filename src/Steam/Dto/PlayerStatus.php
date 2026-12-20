<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final class PlayerStatus
{
    public function __construct(
        public int $missing = 0,
        public int $pending = 0,
    ) {
    }
}
