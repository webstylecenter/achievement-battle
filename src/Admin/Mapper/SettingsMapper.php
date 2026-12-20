<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Mapper;

use AchievementBattle\Admin\Dto\Preferences;
use AchievementBattle\Admin\Dto\Request\SettingsRequest;
use AchievementBattle\Admin\Dto\Response\PortraitResponse;
use AchievementBattle\Admin\Dto\Response\SettingResponse;
use AchievementBattle\Admin\Dto\Response\SettingsResponse;
use AchievementBattle\Admin\Enum\Setting;
use AchievementBattle\Service\AppConfig;
use AchievementBattle\Service\Images;

final readonly class SettingsMapper
{
    public function __construct(private AppConfig $config, private Images $images)
    {
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function response(string $logout, string $token): SettingsResponse
    {
        $fields = [];
        foreach (Setting::cases() as $key) {
            $fields[] = new SettingResponse(
                decimal: $key->decimal(),
                key: $key,
                limits: $key->limits(),
                value: $this->config->number($key),
            );
        }

        $portraits = [];
        foreach ($this->config->players() as $index => $player) {
            $portraits[] = new PortraitResponse(
                $index === 0 ? 'left' : 'right',
                $player->displayName,
                $player->fighterImage,
            );
        }

        return new SettingsResponse(
            fields: $fields,
            hasKey: $this->config->steamApiKey() !== '',
            language: $this->config->steamLanguage(),
            logout: $logout,
            portraits: $portraits,
            showdown: $this->config->showdown(),
            token: $token,
        );
    }

    /**
     * @throws \Random\RandomException
     * @throws \RuntimeException
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function apply(Preferences $preferences, SettingsRequest $request): void
    {
        $preferences->language = $request->language;
        if ($request->apiKey !== '') {
            $preferences->apiKey = $request->apiKey;
        }
        $preferences->set($request->steamConcurrency, Setting::SteamConcurrency);
        $preferences->set($request->steamBatchDelayMs, Setting::SteamBatchDelayMs);
        $preferences->set($request->steamRetryCount, Setting::SteamRetryCount);
        $preferences->set($request->steamMaxGamesPerRun, Setting::SteamMaxGamesPerRun);
        $preferences->set($request->steamRateLimitCooldownSeconds, Setting::SteamRateLimitCooldownSeconds);
        $preferences->set($request->steamFailuresBeforeSkip, Setting::SteamFailuresBeforeSkip);
        $preferences->set($request->steamUnavailableRetrySeconds, Setting::SteamUnavailableRetrySeconds);
        $preferences->set($request->rarityCacheMaxAgeSeconds, Setting::RarityCacheMaxAgeSeconds);
        $preferences->set($request->scoreBasePoints, Setting::ScoreBasePoints);
        $preferences->set($request->scoreSizeThreshold, Setting::ScoreSizeThreshold);
        $preferences->set($request->scoreSizeExponent, Setting::ScoreSizeExponent);
        $preferences->set($request->scoreRarityWeight, Setting::ScoreRarityWeight);
        $preferences->set($request->scoreRarityFloorPercent, Setting::ScoreRarityFloorPercent);
        $preferences->set($request->scoreCompletionBonusPercent, Setting::ScoreCompletionBonusPercent);
        $preferences->set($request->scoreRareThresholdPercent, Setting::ScoreRareThresholdPercent);

        if ($request->left || $request->resetLeft) {
            $preferences->portrait(
                $this->config->players()[0]->key,
                $request->left ? $this->images->store($request->left) : null,
            );
        }
        if ($request->right || $request->resetRight) {
            $preferences->portrait(
                $this->config->players()[1]->key,
                $request->right ? $this->images->store($request->right) : null,
            );
        }
    }
}
