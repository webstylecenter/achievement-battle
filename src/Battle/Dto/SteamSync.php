<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class SteamSync
{
    public function withCooldown(int $until): self
    {
        return clone($this, ['rate_limited' => true, 'rate_limited_until' => $until]);
    }

    /** @param array<mixed> $unavailable_items */
    public function __construct(
        public bool $complete = false,
        public bool $initial_complete = true,
        public int $pending_games = 0,
        public int $missing_games = 0,
        public int $unavailable_games = 0,
        public array $unavailable_items = [],
        public int $processed_this_run = 0,
        public int $temporarily_unavailable_this_run = 0,
        public bool $rate_limited = false,
        public ?int $rate_limited_until = null,
    ) {
    }
}
