<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class PendingGame
{
    public function __construct(
        public int $app_id,
        public string $fingerprint,
        public int $last_played,
        public string $name,
        public string $player_key,
        public string $steam_id,
    ) {
    }
}
