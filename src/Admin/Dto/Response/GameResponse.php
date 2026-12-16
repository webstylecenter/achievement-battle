<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto\Response;

final readonly class GameResponse
{
    public function __construct(
        public bool $checked,
        public ?string $cover,
        public int $id,
        public bool $ignored,
        public bool $missing,
        public string $name,
    ) {
    }
}
