<?php

declare(strict_types=1);

namespace AchievementBattle;

final readonly class AchievementPoints
{
    public function __construct(
        public float $basePoints,
        public float $sizeThreshold,
        public float $sizeExponent,
        public float $rarityWeight,
        public float $rarityFloor,
        public float $completionBonus,
        public float $rarePercent,
    ) {
    }

    public function forUnlock(int $total, ?float $percent): float
    {
        $sizeWeight = min(1.0, $this->sizeThreshold / max(1, $total)) ** $this->sizeExponent;
        $rarityBonus = $percent === null ? 0.0 : $this->rarityWeight * log10(100 / max($this->rarityFloor, $percent));

        return $this->basePoints * $sizeWeight * (1 + $rarityBonus);
    }

    public function forGame(float $points, bool $completed): float
    {
        return $completed ? $points * (1 + $this->completionBonus / 100) : $points;
    }

    public function signature(): string
    {
        return hash('sha256', json_encode($this, JSON_THROW_ON_ERROR));
    }
}
