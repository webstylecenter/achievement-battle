<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

use AchievementBattle\Shared\Dto\StoredRecord;

final readonly class Cooldown implements StoredRecord
{
    public function __construct(
        public int $until,
    ) {
    }
}
