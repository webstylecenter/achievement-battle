<?php

declare(strict_types=1);

namespace AchievementBattle;

final class AchievementPoints
{
    public const RARE_PERCENT = 10.0;

    public static function forUnlock(int $total, ?float $percent): float
    {
        $sizeWeight = min(1.0, (30 / max(1, $total)) ** 1.5);
        $rarityWeight = $percent === null ? 1.0 : 1 + log10(100 / max(0.1, $percent));

        return 10 * $sizeWeight * $rarityWeight;
    }

    public static function forGame(float $points, bool $completed): float
    {
        return $completed ? $points * 1.25 : $points;
    }
}
