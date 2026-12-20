<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class SteamResponse
{
    public function __construct(
        /** @var ?list<SteamGame> */
        public ?array $games = null,
        /** @var ?list<SteamPlayer> */
        public ?array $players = null,
        public ?string $steamid = null,
        public ?int $success = null,
    ) {
    }
}
