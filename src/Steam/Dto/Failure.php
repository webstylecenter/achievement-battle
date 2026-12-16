<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

use AchievementBattle\Shared\Dto\StoredRecord;

final readonly class Failure implements StoredRecord
{
    public function __construct(
        public int $attempts,
        public string $fingerprint,
        public int $last_attempt_at,
        public string $last_error,
        public int $last_status,
    ) {
    }
}
