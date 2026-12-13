<?php

declare(strict_types=1);

return [
    'players' => [
        [
            'key' => 'peter',
            'display_name' => 'Peter van Dam',
            'profile' => 'webstylecenter',
            'profile_type' => 'vanity',
            'fighter_image' => '/assets/fighters/peter.webp',
        ],
        [
            'key' => 'florian',
            'display_name' => 'Florian',
            'profile' => '76561198704122893',
            'profile_type' => 'steamid',
            'fighter_image' => '/assets/fighters/florian.webp',
        ],
    ],

    // Games listed here are completely ignored by the battle and comparison statistics.
    // Defaults for standalone use. The application reads exclusions from the game table.
    'excluded_app_ids' => [
        1454400 => 'Cookie Clicker',
    ],

    // Battle achievements are counted from this point onward.
    // Supported modes:
    // - player_created: use the Steam account creation date of player_key.
    // - date: use the explicit YYYY-MM-DD date below.
    // - all_time: count every unlocked achievement.
    'achievement_start' => [
        'mode' => 'all_time',
        'player_key' => null,
        'date' => null,
    ],

    'rare_achievement_count' => 10,
    'recent_game_count' => 4,

    // Shared games are deliberately focused on active comparisons rather than the full shared library.
    'shared_game_limit' => 16,
    'shared_games_require_both_played' => true,
    'shared_games_exclude_completed_by_either' => true,
];
