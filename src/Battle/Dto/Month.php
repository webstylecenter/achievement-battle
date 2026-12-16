<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class Month
{
    public function __construct(
        public int $ends_at,
        public int $starts_at,
        public string $timezone = 'Europe/Amsterdam',
    ) {
    }
}
