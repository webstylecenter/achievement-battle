<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class PlayerConfig
{
    public function __construct(
        public string $displayName,
        public string $fighterImage,
        public string $key,
        public string $profile,
        public string $profileType,
        public string $shortName,
    ) {
    }

    public function withPortrait(string $url): self
    {
        return clone($this, ['fighterImage' => $url]);
    }
}
