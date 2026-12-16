<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class Percentages
{
    public function __construct(
        /** @var list<Percentage> */
        public array $achievements = [],
    ) {
    }
}
