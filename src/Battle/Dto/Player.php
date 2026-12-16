<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final class Player
{
    /** @var array<string,PlatformScore> */
    public array $platform_scores = [];

    public function __construct(
        public readonly string $key,
        public ?int $account_created = null,
        public int $achievement_count = 0,
        public string $avatar = '',
        public ?float $battle_points = null,
        public int $completed_games = 0,
        public string $fighter_image = '',
        public int $games_included = 0,
        public int $games_with_achievements = 0,
        public int $historical_cache_games = 0,
        public float $hours_played = 0,
        public int $lifetime_achievement_count = 0,
        public int $lifetime_completed_games = 0,
        public int $monthly_achievement_count = 0,
        public string $name = '',
        public ?int $playtime_minutes = null,
        public string $profile_url = '',
        /** @var list<Achievement> */
        public array $rare_achievements = [],
        public ?int $rare_count = null,
        /** @var list<Achievement> */
        public array $recent_achievements = [],
        /** @var list<RecentGame> */
        public array $recent_games = [],
        public ?string $short_name = null,
        public string $steam_id = '',
        public string $steam_name = '',
        public PlayerSync $sync = new PlayerSync(),
        /** @var array<string,int> */
        public array $unlock_days = [],
        /** @var array<string,int> */
        public array $week_days = [],
        public ?float $weekly_achievements_per_hour = null,
    ) {
    }
}
