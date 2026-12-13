<?php

declare(strict_types=1);

namespace AchievementBattle\Notification\Dto;

final readonly class Unlock
{
    public function __construct(
        public string $player,
        public string $achievement,
        public string $game,
    ) {
    }
}
