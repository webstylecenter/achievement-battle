<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class PlaytimeSample
{
    public function __construct(
        public int $achievements,
        public int $minutes,
        public int $timestamp,
    ) {
    }
}
