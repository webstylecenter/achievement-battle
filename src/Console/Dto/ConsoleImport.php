<?php

declare(strict_types=1);

namespace AchievementBattle\Console\Dto;

final readonly class ConsoleImport
{
    public function __construct(
        /** @var array<string,ConsoleAccount> */
        public array $accounts,
        public ?ConsoleSync $sync = null,
    ) {
    }
}
