<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class StatsResponse
{
    public function __construct(
        public ?PlayerStats $playerstats = null,
    ) {
    }
}
