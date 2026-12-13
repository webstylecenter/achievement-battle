<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto\Request;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class SettingsRequest
{
    public function __construct(
        #[SerializedName('STEAM_LANGUAGE'), Assert\NotBlank, Assert\Regex('/^[a-z-]{2,30}$/iD')]
        public string $language,
        #[SerializedName('STEAM_CONCURRENCY')]
        public int $steamConcurrency,
        #[SerializedName('STEAM_BATCH_DELAY_MS')]
        public int $steamBatchDelayMs,
        #[SerializedName('STEAM_RETRY_COUNT')]
        public int $steamRetryCount,
        #[SerializedName('STEAM_MAX_GAMES_PER_RUN')]
        public int $steamMaxGamesPerRun,
        #[SerializedName('STEAM_RATE_LIMIT_COOLDOWN_SECONDS')]
        public int $steamRateLimitCooldownSeconds,
        #[SerializedName('STEAM_FAILURES_BEFORE_SKIP')]
        public int $steamFailuresBeforeSkip,
        #[SerializedName('STEAM_UNAVAILABLE_RETRY_SECONDS')]
        public int $steamUnavailableRetrySeconds,
        #[SerializedName('RARITY_CACHE_MAX_AGE_SECONDS')]
        public int $rarityCacheMaxAgeSeconds,
        #[SerializedName('SCORE_BASE_POINTS')]
        public float $scoreBasePoints,
        #[SerializedName('SCORE_SIZE_THRESHOLD')]
        public float $scoreSizeThreshold,
        #[SerializedName('SCORE_SIZE_EXPONENT')]
        public float $scoreSizeExponent,
        #[SerializedName('SCORE_RARITY_WEIGHT')]
        public float $scoreRarityWeight,
        #[SerializedName('SCORE_RARITY_FLOOR_PERCENT')]
        public float $scoreRarityFloorPercent,
        #[SerializedName('SCORE_COMPLETION_BONUS_PERCENT')]
        public float $scoreCompletionBonusPercent,
        #[SerializedName('SCORE_RARE_THRESHOLD_PERCENT')]
        public float $scoreRareThresholdPercent,
        #[SerializedName('STEAM_API_KEY'), Assert\Regex('/^[a-f0-9]{32}$/iD')]
        public string $apiKey = '',
        #[SerializedName('portrait_peter')]
        public ?UploadedFile $peter = null,
        #[SerializedName('portrait_florian')]
        public ?UploadedFile $florian = null,
        #[SerializedName('reset_portrait_peter')]
        public bool $resetPeter = false,
        #[SerializedName('reset_portrait_florian')]
        public bool $resetFlorian = false,
    ) {
    }
}
