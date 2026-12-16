<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final class MonthlyCounts
{
    public function __construct(
        /** @var array<int,int> */
        public array $buckets = [],
        public ?int $earliestUnlock = null,
        public int $monthly = 0,
    ) {
    }
}
