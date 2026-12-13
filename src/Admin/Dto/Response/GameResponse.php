<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto\Response;

final readonly class GameResponse
{
    public function __construct(
        public int $id,
        public string $name,
        public bool $ignored,
        public ?bool $missing,
        public ?string $cover,
    ) {
    }
}
