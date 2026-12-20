<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

use AchievementBattle\Admin\Enum\Period;

final readonly class PeriodWindow
{
    public function __construct(
        public int $ends_at,
        public int $starts_at,
        public Period $history = Period::Month,
        public Period $period = Period::Year,
        public string $timezone = 'Europe/Amsterdam',
    ) {
    }
}
