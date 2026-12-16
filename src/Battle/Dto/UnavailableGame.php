<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class UnavailableGame
{
    public function __construct(
        public int $app_id,
        public string $name,
        public string $player_key,
        public string $reason,
        public int $retry_after,
    ) {
    }
}
