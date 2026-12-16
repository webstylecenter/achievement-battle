<?php

declare(strict_types=1);

namespace AchievementBattle\Console\Dto;

final readonly class Trophy
{
    public function __construct(
        public string $id,
        public ?string $description = null,
        public ?string $image = null,
        public ?string $name = null,
        public ?float $rarity_percentage = null,
        public int|string|null $unlocked_at = null,
    ) {
    }
}
