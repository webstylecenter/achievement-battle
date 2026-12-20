<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto;

use AchievementBattle\Admin\Enum\Period;
use AchievementBattle\Admin\Enum\Setting;
use AchievementBattle\Admin\Enum\ShowdownMode;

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

    public function showdown(): Showdown
    {
        return new Showdown(
            game: isset($this->values['gameId'], $this->values['gameName'], $this->values['gameTotal'])
                ? new FeaturedGame(
                    (int) $this->values['gameId'],
                    $this->values['gameName'],
                    (int) $this->values['gameTotal'],
                ) : null,
            history: Period::tryFrom($this->values['history'] ?? '') ?? Period::Month,
            mode: ShowdownMode::tryFrom($this->values['showdown'] ?? '') ?? ShowdownMode::Period,
            period: Period::tryFrom($this->values['period'] ?? '') ?? Period::Year,
        );
    }

    public function setShowdown(Showdown $showdown): void
    {
        $this->values['showdown'] = $showdown->mode->value;
        $this->values['period'] = $showdown->period->value;
        $this->values['history'] = $showdown->history->value;
        if ($showdown->game !== null) {
            $this->values['gameId'] = (string) $showdown->game->id;
            $this->values['gameName'] = $showdown->game->name;
            $this->values['gameTotal'] = (string) $showdown->game->total;
        }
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
