<?php

declare(strict_types=1);

namespace AchievementBattle\Console\Dto;

final readonly class ConsoleSync
{
    public function __construct(
        /** @var array<string,string> */
        public array $playstation = [],
    ) {
    }
}
