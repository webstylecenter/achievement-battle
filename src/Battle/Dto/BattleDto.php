<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

use AchievementBattle\Battle\Dto\Response\BattleResponse;
use AchievementBattle\Battle\Provider\BattleProvider;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;

#[ApiResource(operations: [
    new Get(
        uriTemplate: '/battle',
        output: BattleResponse::class,
        provider: BattleProvider::class,
        cacheHeaders: ['no_store' => true],
    ),
])]
final class BattleDto
{
}
