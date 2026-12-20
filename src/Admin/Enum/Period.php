<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Enum;

use DateTimeImmutable;

enum Period: string
{
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';

    public function start(DateTimeImmutable $date): DateTimeImmutable
    {
        return (match ($this) {
            self::Week => $date->modify('monday this week'),
            self::Month => $date->modify('first day of this month'),
            self::Year => $date->setDate((int) $date->format('Y'), 1, 1),
        })->setTime(0, 0);
    }

    public function next(DateTimeImmutable $start): DateTimeImmutable
    {
        return $start->modify('+1 ' . $this->value);
    }
}
