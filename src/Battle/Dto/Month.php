<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class Month
{
    public function __construct(
        public string $starts_at,
        public string $ends_at,
        public string $timezone = 'Europe/Amsterdam',
    ) {
    }
}
