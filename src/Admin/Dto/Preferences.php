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

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function set(float $number, Setting $setting): void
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

    public function storage(): PreferenceData
    {
        return new PreferenceData($this->apiKey, $this->language, $this->values);
    }
}
