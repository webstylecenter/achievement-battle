<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto;

use AchievementBattle\Admin\Enum\Setting;

final class Preferences
{
    /** @param array<string,string> $values */
    public function __construct(
        public ?string $apiKey = null,
        public ?string $language = null,
        private array $values = [],
    ) {
    }

    public function set(Setting $setting, int|float $number): void
    {
        $this->values[$setting->value] = (string) $setting->parse((string) $number);
    }

    public function portrait(string $key, ?string $url): void
    {
        if ($url === null) {
            unset($this->values['portrait_' . $key]);
        } else {
            $this->values['portrait_' . $key] = $url;
        }
    }

    public function value(string $key): ?string
    {
        return match ($key) {
            'STEAM_API_KEY' => $this->apiKey,
            'STEAM_LANGUAGE' => $this->language,
            default => $this->values[$key] ?? null,
        };
    }

    /** @return array<string,string> */
    public function storage(): array
    {
        return array_filter([
            'STEAM_API_KEY' => $this->apiKey,
            'STEAM_LANGUAGE' => $this->language,
        ], 'is_string') + $this->values;
    }
}
