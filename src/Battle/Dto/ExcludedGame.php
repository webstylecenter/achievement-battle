<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class ExcludedGame
{
    public function __construct(
        public int $app_id,
        public string $name,
    ) {
    }
}
