<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Enum;

use AchievementBattle\Admin\Dto\Limits;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

enum Setting: string
{
    case SteamConcurrency = 'STEAM_CONCURRENCY';
    case SteamBatchDelayMs = 'STEAM_BATCH_DELAY_MS';
    case SteamRetryCount = 'STEAM_RETRY_COUNT';
    case SteamMaxGamesPerRun = 'STEAM_MAX_GAMES_PER_RUN';
    case SteamRateLimitCooldownSeconds = 'STEAM_RATE_LIMIT_COOLDOWN_SECONDS';
    case SteamFailuresBeforeSkip = 'STEAM_FAILURES_BEFORE_SKIP';
    case SteamUnavailableRetrySeconds = 'STEAM_UNAVAILABLE_RETRY_SECONDS';
    case RarityCacheMaxAgeSeconds = 'RARITY_CACHE_MAX_AGE_SECONDS';
    case ScoreBasePoints = 'SCORE_BASE_POINTS';
    case ScoreSizeThreshold = 'SCORE_SIZE_THRESHOLD';
    case ScoreSizeExponent = 'SCORE_SIZE_EXPONENT';
    case ScoreRarityWeight = 'SCORE_RARITY_WEIGHT';
    case ScoreRarityFloorPercent = 'SCORE_RARITY_FLOOR_PERCENT';
    case ScoreCompletionBonusPercent = 'SCORE_COMPLETION_BONUS_PERCENT';
    case ScoreRareThresholdPercent = 'SCORE_RARE_THRESHOLD_PERCENT';

    public function limits(): Limits
    {
        return match ($this) {
            self::SteamConcurrency => new Limits(2, 6, 1),
            self::SteamBatchDelayMs => new Limits(350, 5000, 0),
            self::SteamRetryCount => new Limits(5, 8, 1),
            self::SteamMaxGamesPerRun => new Limits(20, 100, 1),
            self::SteamRateLimitCooldownSeconds => new Limits(1800, 86400, 60),
            self::SteamFailuresBeforeSkip => new Limits(1, 10, 1),
            self::SteamUnavailableRetrySeconds => new Limits(86400, 2592000, 3600),
            self::RarityCacheMaxAgeSeconds => new Limits(604800, 31536000, 3600),
            self::ScoreBasePoints => new Limits(10, 1000000, 0),
            self::ScoreSizeThreshold => new Limits(30, 1000000, 1),
            self::ScoreSizeExponent => new Limits(1.5, 10, 0),
            self::ScoreRarityWeight => new Limits(1, 100, 0),
            self::ScoreRarityFloorPercent => new Limits(0.1, 100, 0.000001),
            self::ScoreCompletionBonusPercent => new Limits(25, 1000, 0),
            self::ScoreRareThresholdPercent => new Limits(10, 100, 0),
        };
    }

    public function decimal(): bool
    {
        return str_starts_with($this->value, 'SCORE_');
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function parse(string $value): float
    {
        $number = filter_var($value, $this->decimal() ? FILTER_VALIDATE_FLOAT : FILTER_VALIDATE_INT);
        $limits = $this->limits();
        if (
            (!is_int($number) && !is_float($number)) || !is_finite($number)
            || $number < $limits->min || $number > $limits->max
        ) {
            throw new BadRequestHttpException('Invalid ' . $this->value);
        }

        return (float) $number;
    }
}
