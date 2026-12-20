<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class GameBattle
{
    /** @param array<string,int> $players */
    public function __construct(
        public string $image,
        public string $name,
        public array $players,
        public int $total,
    ) {
    }
}
