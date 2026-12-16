<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

use AchievementBattle\Shared\Dto\StoredRecord;

final readonly class CachedAchievements implements StoredRecord
{
    public function __construct(
        public AchievementData $data,
        public ?string $game_fingerprint = null,
        public ?string $last_error = null,
        public ?int $last_status = null,
        public ?int $retry_after = null,
        public bool $unavailable = false,
    ) {
    }
}
