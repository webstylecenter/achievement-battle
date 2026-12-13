<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto\Response;

use AchievementBattle\Battle\Dto\Snapshot;

final readonly class BattleResponse
{
    public function __construct(
        public Snapshot $snapshot,
        public string $hub,
        public string $pushKey,
    ) {
    }
}
