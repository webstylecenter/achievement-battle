<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto\Request;

use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class GameRequest
{
    public function __construct(
        public ?UploadedFile $cover = null,
        public bool $ignored = false,
        public bool $reset = false,
    ) {
    }
}
