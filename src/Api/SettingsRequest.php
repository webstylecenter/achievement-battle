<?php

declare(strict_types=1);

namespace AchievementBattle\Api;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class SettingsRequest
{
    public const RANGES = [
        'STEAM_CONCURRENCY' => [1, 6],
        'STEAM_BATCH_DELAY_MS' => [0, 5000],
        'STEAM_RETRY_COUNT' => [1, 8],
        'STEAM_MAX_GAMES_PER_RUN' => [1, 100],
        'STEAM_RATE_LIMIT_COOLDOWN_SECONDS' => [60, 86400],
        'STEAM_FAILURES_BEFORE_SKIP' => [1, 10],
        'STEAM_UNAVAILABLE_RETRY_SECONDS' => [3600, 2592000],
        'RARITY_CACHE_MAX_AGE_SECONDS' => [3600, 31536000],
        'SCORE_BASE_POINTS' => [0, 1000000],
        'SCORE_SIZE_THRESHOLD' => [1, 1000000],
        'SCORE_SIZE_EXPONENT' => [0, 10],
        'SCORE_RARITY_WEIGHT' => [0, 100],
        'SCORE_RARITY_FLOOR_PERCENT' => [0.000001, 100],
        'SCORE_COMPLETION_BONUS_PERCENT' => [0, 1000],
        'SCORE_RARE_THRESHOLD_PERCENT' => [0, 100],
    ];

    /** @param array<string,string> $values */
    private function __construct(public array $values)
    {
    }

    /** @param array<array-key,mixed> $input */
    public static function from(array $input): self
    {
        $values = [];
        foreach (self::RANGES as $field => [$min, $max]) {
            $value = $input[$field] ?? null;
            $filter = str_starts_with($field, 'SCORE_') ? FILTER_VALIDATE_FLOAT : FILTER_VALIDATE_INT;
            $number = filter_var($value, $filter);
            if (!is_string($value) || $number === false || $number < $min || $number > $max) {
                throw new BadRequestHttpException('Invalid ' . $field);
            }
            $values[$field] = $value;
        }
        $language = $input['STEAM_LANGUAGE'] ?? null;
        if (!is_string($language) || !preg_match('/^[a-z-]{2,30}$/iD', $language)) {
            throw new BadRequestHttpException('Invalid language.');
        }
        $values['STEAM_LANGUAGE'] = $language;
        if (is_string($input['STEAM_API_KEY'] ?? null) && $input['STEAM_API_KEY'] !== '') {
            $values['STEAM_API_KEY'] = $input['STEAM_API_KEY'];
        }

        return new self($values);
    }
}
