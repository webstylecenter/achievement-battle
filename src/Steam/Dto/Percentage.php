<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class Percentage
{
    public function __construct(
        public string $name,
        public float|string $percent,
    ) {
    }
}
