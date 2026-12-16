<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class SteamEnvelope
{
    public function __construct(
        public ?SteamResponse $response = null,
    ) {
    }
}
