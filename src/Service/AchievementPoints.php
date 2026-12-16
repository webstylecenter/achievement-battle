<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

final readonly class AchievementPoints
{
    public function __construct(
        public float $basePoints,
        public float $completionBonus,
        public float $rarePercent,
        public float $rarityFloor,
        public float $rarityWeight,
        public float $sizeExponent,
        public float $sizeThreshold,
    ) {
    }

    public function forUnlock(?float $percent, int $total): float
    {
        $sizeWeight = min(1.0, $this->sizeThreshold / max(1, $total)) ** $this->sizeExponent;
        $rarityBonus = $percent === null ? 0.0 : $this->rarityWeight * log10(100 / max($this->rarityFloor, $percent));

        return $this->basePoints * $sizeWeight * (1 + $rarityBonus);
    }

    public function forGame(bool $completed, float $points): float
    {
        return $completed ? $points * (1 + $this->completionBonus / 100) : $points;
    }

    /**
     * @throws \JsonException
     */
    public function signature(): string
    {
        return hash('sha256', json_encode($this, JSON_THROW_ON_ERROR));
    }
}
