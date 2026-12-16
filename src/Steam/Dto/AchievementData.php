<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class AchievementData
{
    public function __construct(
        /** @var list<EarnedAchievement> */
        public array $achievements = [],
        public int $total = 0,
        public int $unlocked = 0,
    ) {
    }
}
