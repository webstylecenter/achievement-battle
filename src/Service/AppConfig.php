<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Admin\Dto\Preferences;
use AchievementBattle\Admin\Dto\Showdown;
use AchievementBattle\Admin\Enum\Setting;
use AchievementBattle\Battle\Dto\BattleConfig;
use AchievementBattle\Battle\Dto\PlayerConfig;
use AchievementBattle\Repositories\GameRepository;
use DateTimeImmutable;
use RuntimeException;

final class AppConfig
{
    private readonly BattleConfig $settings;
    private readonly Preferences $preferences;
    /** @var array<int,string> */
    private readonly array $excluded;

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \SodiumException
     */
    public function __construct(
        string $rootDirectory,
        ?GameRepository $games = null,
        ?Settings $preferences = null,
    ) {
        $settings = require $rootDirectory . '/config/config.php';
        if (!$settings instanceof BattleConfig || count($settings->players) !== 2) {
            throw new RuntimeException('Exactly two players must be configured.');
        }
        foreach ($settings->players as $player) {
            if (!preg_match('/^[a-z][a-z0-9_]*$/D', $player->key)) {
                throw new RuntimeException('Invalid player key.');
            }
        }
        if ($settings->players[0]->key === $settings->players[1]->key) {
            throw new RuntimeException('Player keys must be unique.');
        }
        $this->settings = $settings;
        $this->preferences = $preferences?->load() ?? new Preferences();
        $this->excluded = $games?->ignored() ?? $settings->excludedAppIds;
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function achievementPoints(): AchievementPoints
    {
        return new AchievementPoints(
            basePoints: $this->number(Setting::ScoreBasePoints),
            completionBonus: $this->number(Setting::ScoreCompletionBonusPercent),
            rarePercent: $this->number(Setting::ScoreRareThresholdPercent),
            rarityFloor: $this->number(Setting::ScoreRarityFloorPercent),
            rarityWeight: $this->number(Setting::ScoreRarityWeight),
            sizeExponent: $this->number(Setting::ScoreSizeExponent),
            sizeThreshold: $this->number(Setting::ScoreSizeThreshold),
        );
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function number(Setting $setting): float
    {
        return $setting->parse($this->envString($setting->value, (string) $setting->limits()->default));
    }

    public function showdown(): Showdown
    {
        return $this->preferences->showdown();
    }

    public function steamApiKey(): string
    {
        return $this->envString('STEAM_API_KEY');
    }

    public function steamLanguage(): string
    {
        return $this->envString('STEAM_LANGUAGE', 'english');
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function steamConcurrency(): int
    {
        return (int) $this->number(Setting::SteamConcurrency);
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function steamBatchDelayMilliseconds(): int
    {
        return (int) $this->number(Setting::SteamBatchDelayMs);
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function steamRetryCount(): int
    {
        return (int) $this->number(Setting::SteamRetryCount);
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function rarityCacheMaxAgeSeconds(): int
    {
        return (int) $this->number(Setting::RarityCacheMaxAgeSeconds);
    }

    /** @return list<PlayerConfig> */
    public function players(): array
    {
        $players = [];
        foreach ($this->settings->players as $player) {
            $players[] = $player->withPortrait(
                $this->preferences->value('portrait_' . $player->key) ?? $player->fighterImage,
            );
        }

        return $players;
    }

    /** @return array<int,string> */
    public function excludedAppIds(): array
    {
        return $this->excluded;
    }

    /**
     * @throws \RuntimeException
     */
    public function achievementStartMode(): string
    {
        $mode = $this->settings->mode;

        if (!in_array($mode, ['all_time', 'date', 'player_created'], true)) {
            throw new RuntimeException('achievement_start.mode must be all_time, date or player_created.');
        }

        return $mode;
    }

    /**
     * @throws \RuntimeException
     */
    public function achievementStartPlayerKey(): ?string
    {
        $value = $this->settings->playerKey;

        if ($value === null) {
            return null;
        }

        if ($value === '') {
            throw new RuntimeException('achievement_start.player_key must be a non-empty string or null.');
        }

        return $value;
    }

    /**
     * @throws \RuntimeException
     */
    public function achievementStartDate(): ?string
    {
        $value = $this->settings->date;

        if ($value === null) {
            return null;
        }

        if ($value === '') {
            throw new RuntimeException('achievement_start.date must be YYYY-MM-DD or null.');
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new RuntimeException('achievement_start.date must use the YYYY-MM-DD format.');
        }

        return $value;
    }

    public function rareAchievementCount(): int
    {
        return max(0, $this->settings->rareAchievementCount);
    }

    public function recentGameCount(): int
    {
        return max(1, $this->settings->recentGameCount);
    }

    public function sharedGameLimit(): int
    {
        return max(1, $this->settings->sharedGameLimit);
    }

    public function sharedGamesRequireBothPlayed(): bool
    {
        return $this->settings->sharedGamesRequireBothPlayed;
    }

    public function sharedGamesExcludeCompletedByEither(): bool
    {
        return $this->settings->sharedGamesExcludeCompletedByEither;
    }

    private function envString(string $name, string $default = ''): string
    {
        $value = $this->preferences->value($name) ?? $_ENV[$name] ?? getenv($name);

        return is_string($value) && $value !== '' ? $value : $default;
    }
}
