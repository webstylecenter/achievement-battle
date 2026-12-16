<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

use AchievementBattle\Shared\Dto\StoredRecord;

final readonly class GameNames implements StoredRecord
{
    public function __construct(
        /** @var array<int,string> */
        public array $names,
    ) {
    }
}
