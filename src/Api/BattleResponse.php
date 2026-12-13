<?php

declare(strict_types=1);

namespace AchievementBattle\Api;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;

#[ApiResource(operations: [
    new Get(uriTemplate: '/battle', provider: BattleProvider::class, cacheHeaders: ['no_store' => true]),
])]
final readonly class BattleResponse
{
    /** @param array<string,mixed> $snapshot */
    public function __construct(
        public array $snapshot,
        public string $hub,
        public string $pushKey,
    ) {
    }
}
