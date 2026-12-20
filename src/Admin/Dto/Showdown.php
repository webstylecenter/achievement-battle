<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto;

use AchievementBattle\Admin\Enum\Period;
use AchievementBattle\Admin\Enum\ShowdownMode;

final readonly class Showdown
{
    public function __construct(
        public ?FeaturedGame $game = null,
        public Period $history = Period::Month,
        public ShowdownMode $mode = ShowdownMode::Period,
        public Period $period = Period::Year,
    ) {
    }
}
