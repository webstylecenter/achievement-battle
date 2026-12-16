<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto;

final readonly class Limits
{
    public function __construct(
        public float $default,
        public int $max,
        public float $min,
    ) {
    }
}
