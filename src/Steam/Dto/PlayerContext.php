<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

use AchievementBattle\Battle\Dto\PlayerConfig;

final readonly class PlayerContext
{
    public function __construct(
        public PlayerConfig $config,
        /** @var array<int,SteamGame> */
        public array $games,
        /** @var list<SteamGame> */
        public array $recent,
        public string $steam_id,
        public SteamPlayer $summary,
    ) {
    }
}
