<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto;

final readonly class FeaturedGame
{
    public function __construct(
        public int $id,
        public string $name,
        public int $total,
    ) {
    }
}
