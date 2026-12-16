<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

use AchievementBattle\Shared\Dto\StoredRecord;

final readonly class PlaytimeSamples implements StoredRecord
{
    public function __construct(
        /** @var list<PlaytimeSample> */
        public array $samples,
    ) {
    }
}
