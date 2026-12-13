<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto;

final readonly class Limits
{
    public function __construct(
        public int|float $min,
        public int $max,
        public int|float $default,
    ) {
    }
}
