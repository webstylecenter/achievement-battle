<?php

declare(strict_types=1);

namespace AchievementBattle\Console\Dto;

final readonly class ConsoleGame
{
    public function __construct(
        public string $id,
        /** @var list<Trophy> */
        public array $achievements = [],
        public ?string $image = null,
        public ?string $name = null,
        public ?int $total = null,
    ) {
    }
}
