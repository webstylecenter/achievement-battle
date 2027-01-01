<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Enum;

enum ShowdownMode: string
{
    case Hidden = 'hidden';
    case Period = 'period';
    case Game = 'game';
    case YearAndGame = 'year_game';

    public function includesGame(): bool
    {
        return $this === self::Game || $this === self::YearAndGame;
    }
}
