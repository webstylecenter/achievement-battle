<?php

declare(strict_types=1);

namespace AchievementBattle\Console\Dto;

final readonly class ConsoleAccount
{
    public function __construct(
        /** @var ?list<ConsoleGame> */
        public ?array $playstation = null,
    ) {
    }
}
