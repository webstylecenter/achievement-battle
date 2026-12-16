<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class FetchResult
{
    public function __construct(
        public ?AchievementData $data,
        public bool $private,
        public bool $rate_limited,
        public string $reason,
        public int $status,
    ) {
    }
}
