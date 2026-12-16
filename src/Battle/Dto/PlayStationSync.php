<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class PlayStationSync
{
    /** @param list<string> $missing_players */
    public function __construct(
        public ?string $last_success_at,
        public array $missing_players,
        public bool $stale,
    ) {
    }
}
