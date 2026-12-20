<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class GameProgress
{
    public function __construct(
        public float $hours,
        public float $percentage,
        public int $unlocked,
    ) {
    }
}
