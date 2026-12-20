<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final class PlatformScore
{
    /** @var array<int,int> */
    #[\Symfony\Component\Serializer\Attribute\Ignore]
    public array $periodBuckets = [];

    public function __construct(
        public int $achievement_count = 0,
        public float $battle_points = 0,
        public int $completed_games = 0,
        public int $games_with_achievements = 0,
        public float $hours_played = 0,
        public bool $imported = true,
        public int $lifetime_achievement_count = 0,
        public int $lifetime_completed_games = 0,
        public int $period_achievement_count = 0,
        public ?int $playtime_minutes = null,
        /** @var list<Achievement> */
        public array $rare_achievements = [],
        public int $rare_count = 0,
        /** @var list<Achievement> */
        public array $recent_achievements = [],
        /** @var list<RecentGame> */
        public array $recent_games = [],
        /** @var array<string,int> */
        public array $unlock_days = [],
        /** @var array<string,int> */
        public array $week_days = [],
        public ?float $weekly_achievements_per_hour = null,
    ) {
    }
}
