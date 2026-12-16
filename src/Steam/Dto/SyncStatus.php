<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

use AchievementBattle\Battle\Dto\UnavailableGame;

final class SyncStatus
{
    public function __construct(
        public int $missing = 0,
        public int $pending = 0,
        /** @var array<string,PlayerStatus> */
        public array $players = [],
        /** @var list<UnavailableGame> */
        public array $unavailable = [],
    ) {
    }
}
