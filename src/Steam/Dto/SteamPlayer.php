<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class SteamPlayer
{
    public function __construct(
        public ?string $avatarfull = null,
        public ?string $personaname = null,
        public ?string $profileurl = null,
        public ?int $timecreated = null,
    ) {
    }
}
