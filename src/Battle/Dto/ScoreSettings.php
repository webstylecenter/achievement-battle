<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class ScoreSettings
{
    public function __construct(
        public float $rare_percent,
        public float $size_threshold,
        public float $completion_bonus,
    ) {
    }
}
