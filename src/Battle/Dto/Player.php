<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final class Player
{
    /** @var array<string,array<string,mixed>> */
    public array $platform_scores = [];

    /**
     * @param list<array<string,mixed>> $recent_games
     * @param list<array<string,mixed>> $rare_achievements
     * @param list<array<string,mixed>> $recent_achievements
     * @param array<string,int> $unlock_days
     * @param array<string,int> $week_days
     * @param array<string,int> $sync
     */
    public function __construct(
        public readonly string $key,
        public string $name = '',
        public string $steam_name = '',
        public string $steam_id = '',
        public ?int $account_created = null,
        public string $avatar = '',
        public string $fighter_image = '',
        public string $profile_url = '',
        public int $achievement_count = 0,
        public int $lifetime_achievement_count = 0,
        public int $completed_games = 0,
        public int $lifetime_completed_games = 0,
        public int $games_with_achievements = 0,
        public int $games_included = 0,
        public float $hours_played = 0,
        public ?int $playtime_minutes = null,
        public ?float $weekly_achievements_per_hour = null,
        public int $monthly_achievement_count = 0,
        public ?float $battle_points = null,
        public ?int $rare_count = null,
        public int $historical_cache_games = 0,
        public array $recent_games = [],
        public array $rare_achievements = [],
        public array $recent_achievements = [],
        public array $unlock_days = [],
        public array $week_days = [],
        public array $sync = [],
    ) {
    }
}
