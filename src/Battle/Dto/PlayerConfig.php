<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class PlayerConfig
{
    public function __construct(
        public string $key,
        public string $displayName,
        public string $profile,
        public string $profileType,
        public string $fighterImage,
    ) {
    }
}
