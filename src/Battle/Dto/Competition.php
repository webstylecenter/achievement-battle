<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class Competition
{
    public function __construct(
        public string $mode,
        public ?int $timestamp = null,
        public ?string $starts_at = null,
        public ?string $source_player = null,
    ) {
    }
}
