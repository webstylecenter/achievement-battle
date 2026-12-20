<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

use AchievementBattle\Shared\Dto\StoredRecord;

final readonly class PeriodScores implements StoredRecord
{
    public function __construct(
        /** @var array<string,int> */
        public array $counts,
        /** @var list<PeriodScore> */
        public array $history,
        public string $signature,
    ) {
    }
}
