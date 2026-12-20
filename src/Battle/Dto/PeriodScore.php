<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class PeriodScore
{
    public function __construct(
        public int $ends_at,
        /** @var array<string,int> */
        public array $players,
        public int $starts_at,
    ) {
    }
}
