<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Enum;

enum ShowdownMode: string
{
    case Hidden = 'hidden';
    case Period = 'period';
    case Game = 'game';
}
