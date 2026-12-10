<?php

declare(strict_types=1);

namespace AchievementBattle;

final class JsonRecord
{
    /** @return array<string, mixed>|null */
    public static function from(mixed $value): ?array
    {
        if (!is_array($value)) {
            return null;
        }

        return array_filter($value, 'is_string', ARRAY_FILTER_USE_KEY);
    }
}
