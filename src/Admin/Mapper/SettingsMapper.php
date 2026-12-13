<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Mapper;

use AchievementBattle\Admin\Dto\Preferences;
use AchievementBattle\Admin\Dto\Request\SettingsRequest;
use AchievementBattle\Admin\Dto\Response\PortraitResponse;
use AchievementBattle\Admin\Dto\Response\SettingResponse;
use AchievementBattle\Admin\Dto\Response\SettingsResponse;
use AchievementBattle\Admin\Enum\Setting;
use AchievementBattle\Admin\Images;
use AchievementBattle\AppConfig;

final readonly class SettingsMapper
{
    public function __construct(private Images $images)
    {
    }

    public function response(AppConfig $config, string $token, string $logout): SettingsResponse
    {
        $fields = [];
        foreach (Setting::cases() as $key) {
            $fields[] = new SettingResponse($key, $config->number($key), $key->limits(), $key->decimal());
        }

        $portraits = [];
        foreach ($config->players() as $player) {
            $portraits[] = new PortraitResponse($player->key, $player->fighterImage);
        }

        return new SettingsResponse(
            $config->steamLanguage(),
            $fields,
            $portraits,
            $config->steamApiKey() !== '',
            $token,
            $logout,
        );
    }

    public function apply(SettingsRequest $request, Preferences $preferences): void
    {
        $preferences->language = $request->language;
        if ($request->apiKey !== '') {
            $preferences->apiKey = $request->apiKey;
        }
        $preferences->set(Setting::SteamConcurrency, $request->steamConcurrency);
        $preferences->set(Setting::SteamBatchDelayMs, $request->steamBatchDelayMs);
        $preferences->set(Setting::SteamRetryCount, $request->steamRetryCount);
        $preferences->set(Setting::SteamMaxGamesPerRun, $request->steamMaxGamesPerRun);
        $preferences->set(Setting::SteamRateLimitCooldownSeconds, $request->steamRateLimitCooldownSeconds);
        $preferences->set(Setting::SteamFailuresBeforeSkip, $request->steamFailuresBeforeSkip);
        $preferences->set(Setting::SteamUnavailableRetrySeconds, $request->steamUnavailableRetrySeconds);
        $preferences->set(Setting::RarityCacheMaxAgeSeconds, $request->rarityCacheMaxAgeSeconds);
        $preferences->set(Setting::ScoreBasePoints, $request->scoreBasePoints);
        $preferences->set(Setting::ScoreSizeThreshold, $request->scoreSizeThreshold);
        $preferences->set(Setting::ScoreSizeExponent, $request->scoreSizeExponent);
        $preferences->set(Setting::ScoreRarityWeight, $request->scoreRarityWeight);
        $preferences->set(Setting::ScoreRarityFloorPercent, $request->scoreRarityFloorPercent);
        $preferences->set(Setting::ScoreCompletionBonusPercent, $request->scoreCompletionBonusPercent);
        $preferences->set(Setting::ScoreRareThresholdPercent, $request->scoreRareThresholdPercent);

        if ($request->peter || $request->resetPeter) {
            $preferences->portrait('peter', $request->peter ? $this->images->store($request->peter) : null);
        }
        if ($request->florian || $request->resetFlorian) {
            $preferences->portrait('florian', $request->florian ? $this->images->store($request->florian) : null);
        }
    }
}
