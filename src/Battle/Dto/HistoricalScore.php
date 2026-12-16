<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class HistoricalScore
{
    public function __construct(
        public int $battle,
        public int $battle_perfect,
        public int $cache_files,
        /** @var array<string,int> */
        public array $days,
        public int $games_with_achievements,
        public int $lifetime,
        public int $lifetime_perfect,
        public float $points,
        public int $rare,
        /** @var list<Achievement> */
        public array $recent_achievements,
        /** @var array<string,int> */
        public array $week_days,
    ) {
    }
}
