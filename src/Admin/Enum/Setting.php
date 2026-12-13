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
            self::SteamConcurrency => new Limits(1, 6, 2),
            self::SteamBatchDelayMs => new Limits(0, 5000, 350),
            self::SteamRetryCount => new Limits(1, 8, 5),
            self::SteamMaxGamesPerRun => new Limits(1, 100, 20),
            self::SteamRateLimitCooldownSeconds => new Limits(60, 86400, 1800),
            self::SteamFailuresBeforeSkip => new Limits(1, 10, 1),
            self::SteamUnavailableRetrySeconds => new Limits(3600, 2592000, 86400),
            self::RarityCacheMaxAgeSeconds => new Limits(3600, 31536000, 604800),
            self::ScoreBasePoints => new Limits(0, 1000000, 10),
            self::ScoreSizeThreshold => new Limits(1, 1000000, 30),
            self::ScoreSizeExponent => new Limits(0, 10, 1.5),
            self::ScoreRarityWeight => new Limits(0, 100, 1),
            self::ScoreRarityFloorPercent => new Limits(0.000001, 100, 0.1),
            self::ScoreCompletionBonusPercent => new Limits(0, 1000, 25),
            self::ScoreRareThresholdPercent => new Limits(0, 100, 10),
        };
    }

    public function decimal(): bool
    {
        return str_starts_with($this->value, 'SCORE_');
    }

    public function parse(string $value): int|float
    {
        $number = filter_var($value, $this->decimal() ? FILTER_VALIDATE_FLOAT : FILTER_VALIDATE_INT);
        $limits = $this->limits();
        if (
            (!is_int($number) && !is_float($number)) || !is_finite($number)
            || $number < $limits->min || $number > $limits->max
        ) {
            throw new BadRequestHttpException('Invalid ' . $this->value);
        }

        return $number;
    }
}
