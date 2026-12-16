<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto;

final readonly class PreferenceData
{
    public function __construct(
        public ?string $apiKey,
        public ?string $language,
        /** @var array<string,string> */
        public array $values,
    ) {
    }
}
