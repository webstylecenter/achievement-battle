<?php

declare(strict_types=1);

namespace AchievementBattle;

use AchievementBattle\Admin\Settings;
use Doctrine\DBAL\Connection;
use DateTimeImmutable;
use RuntimeException;

final class AppConfig
{
    /** @var array<string, mixed> */
    private array $settings;

    /** @var array<string, string> */
    private array $env;

    public function __construct(
        private readonly string $rootDirectory,
        ?Settings $preferences = null,
        ?Connection $db = null,
    ) {
        $settings = require $rootDirectory . '/config/config.php';

        if (!is_array($settings)) {
            throw new RuntimeException('config/config.php must return an array.');
        }

        /** @var array<string, mixed> $settings */
        $this->settings = $settings;
        $this->env = $preferences?->values() ?? [];
        if ($db !== null) {
            $this->settings['excluded_app_ids'] = $db->fetchAllKeyValue('SELECT id,name FROM game WHERE ignored = 1');
        }
    }

    public function steamClient(): SteamApiClient
    {
        return new SteamApiClient(
            $this->steamApiKey(),
            $this->steamLanguage(),
            $this->steamConcurrency(),
            $this->steamBatchDelayMilliseconds(),
            $this->steamRetryCount(),
        );
    }

    public function achievementPoints(): AchievementPoints
    {
        return new AchievementPoints(
            basePoints: $this->scoreSetting('SCORE_BASE_POINTS', 10, 0, 1000000),
            sizeThreshold: $this->scoreSetting('SCORE_SIZE_THRESHOLD', 30, 1, 1000000),
            sizeExponent: $this->scoreSetting('SCORE_SIZE_EXPONENT', 1.5, 0, 10),
            rarityWeight: $this->scoreSetting('SCORE_RARITY_WEIGHT', 1, 0, 100),
            rarityFloor: $this->scoreSetting('SCORE_RARITY_FLOOR_PERCENT', 0.1, 0.000001, 100),
            completionBonus: $this->scoreSetting('SCORE_COMPLETION_BONUS_PERCENT', 25, 0, 1000),
            rarePercent: $this->scoreSetting('SCORE_RARE_THRESHOLD_PERCENT', 10, 0, 100),
        );
    }

    private function scoreSetting(string $name, float $default, float $minimum, float $maximum): float
    {
        $raw = $this->envString($name);
        if ($raw === '') {
            return $default;
        }

        $value = filter_var($raw, FILTER_VALIDATE_FLOAT);
        if (!is_float($value) || !is_finite($value) || $value < $minimum || $value > $maximum) {
            throw new RuntimeException(sprintf('%s must be between %g and %g.', $name, $minimum, $maximum));
        }

        return $value;
    }

    public function rootDirectory(): string
    {
        return $this->rootDirectory;
    }

    public function steamApiKey(): string
    {
        return $this->envString('STEAM_API_KEY');
    }

    public function steamLanguage(): string
    {
        return $this->envString('STEAM_LANGUAGE', 'english');
    }

    public function steamConcurrency(): int
    {
        return max(1, min(6, $this->envInt('STEAM_CONCURRENCY', 2)));
    }

    public function steamBatchDelayMilliseconds(): int
    {
        return max(0, min(5000, $this->envInt('STEAM_BATCH_DELAY_MS', 350)));
    }

    public function steamRetryCount(): int
    {
        return max(1, min(8, $this->envInt('STEAM_RETRY_COUNT', 5)));
    }

    public function rarityCacheMaxAgeSeconds(): int
    {
        return max(3600, $this->envInt('RARITY_CACHE_MAX_AGE_SECONDS', 604800));
    }

    /**
     * @return list<array{
     *     key: string, display_name: string, profile: string, profile_type: string, fighter_image: string
     * }>
     */
    public function players(): array
    {
        $players = $this->settings['players'] ?? null;

        if (!is_array($players) || count($players) !== 2) {
            throw new RuntimeException('Exactly two players must be configured.');
        }

        $normalizedPlayers = [];

        foreach ($players as $player) {
            if (!is_array($player)) {
                throw new RuntimeException('Each player configuration must be an array.');
            }

            $key = $player['key'] ?? null;
            $displayName = $player['display_name'] ?? null;
            $profile = $player['profile'] ?? null;
            $profileType = $player['profile_type'] ?? null;
            $fighterImage = $player['fighter_image'] ?? null;

            if (
                !is_string($key)
                || !is_string($displayName)
                || !is_string($profile)
                || !is_string($profileType)
                || !is_string($fighterImage)
            ) {
                throw new RuntimeException('Invalid player configuration.');
            }

            $normalizedPlayers[] = [
                'key' => $key,
                'display_name' => $displayName,
                'profile' => $profile,
                'profile_type' => $profileType,
                'fighter_image' => $this->env['portrait_' . $key] ?? $fighterImage,
            ];
        }

        return $normalizedPlayers;
    }

    /** @return array<int, string> */
    public function excludedAppIds(): array
    {
        $excluded = $this->settings['excluded_app_ids'] ?? [];

        if (!is_array($excluded)) {
            throw new RuntimeException('excluded_app_ids must be an array.');
        }

        $normalized = [];

        foreach ($excluded as $appId => $name) {
            if (!is_int($appId) || !is_string($name)) {
                throw new RuntimeException('Excluded games must use integer AppIDs and string names.');
            }

            $normalized[$appId] = $name;
        }

        return $normalized;
    }

    public function achievementStartMode(): string
    {
        $settings = $this->achievementStartSettings();
        $mode = $settings['mode'] ?? 'all_time';

        if (!is_string($mode) || !in_array($mode, ['all_time', 'date', 'player_created'], true)) {
            throw new RuntimeException('achievement_start.mode must be all_time, date or player_created.');
        }

        return $mode;
    }

    public function achievementStartPlayerKey(): ?string
    {
        $settings = $this->achievementStartSettings();
        $value = $settings['player_key'] ?? null;

        if ($value === null) {
            return null;
        }

        if (!is_string($value) || $value === '') {
            throw new RuntimeException('achievement_start.player_key must be a non-empty string or null.');
        }

        return $value;
    }

    public function achievementStartDate(): ?string
    {
        $settings = $this->achievementStartSettings();
        $value = $settings['date'] ?? null;

        if ($value === null) {
            return null;
        }

        if (!is_string($value) || $value === '') {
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
        return max(0, $this->settingInt('rare_achievement_count', 10));
    }

    public function recentGameCount(): int
    {
        return max(1, $this->settingInt('recent_game_count', 4));
    }

    public function sharedGameLimit(): int
    {
        return max(1, $this->settingInt('shared_game_limit', 16));
    }

    public function sharedGamesRequireBothPlayed(): bool
    {
        return $this->settingBool('shared_games_require_both_played', true);
    }

    public function sharedGamesExcludeCompletedByEither(): bool
    {
        return $this->settingBool('shared_games_exclude_completed_by_either', true);
    }

    /** @return array<string, mixed> */
    private function achievementStartSettings(): array
    {
        $settings = $this->settings['achievement_start'] ?? [];

        if (!is_array($settings)) {
            throw new RuntimeException('achievement_start must be an array.');
        }

        /** @var array<string, mixed> $settings */
        return $settings;
    }

    public function envString(string $name, string $default = ''): string
    {
        $value = $this->env[$name] ?? $_ENV[$name] ?? getenv($name);

        return is_string($value) && $value !== '' ? $value : $default;
    }

    public function envInt(string $name, int $default): int
    {
        $value = $this->envString($name);

        if ($value === '') {
            return $default;
        }

        $validated = filter_var($value, FILTER_VALIDATE_INT);

        return is_int($validated) ? $validated : $default;
    }

    private function settingInt(string $name, int $default): int
    {
        $value = $this->settings[$name] ?? $default;

        return is_int($value) ? $value : $default;
    }

    private function settingBool(string $name, bool $default): bool
    {
        $value = $this->settings[$name] ?? $default;

        return is_bool($value) ? $value : $default;
    }
}
