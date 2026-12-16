<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class BattleConfig
{
    public function __construct(
        /** @var array<int,string> */
        public array $excludedAppIds,
        /** @var list<PlayerConfig> */
        public array $players,
        public ?string $date = null,
        public string $mode = 'all_time',
        public ?string $playerKey = null,
        public int $rareAchievementCount = 10,
        public int $recentGameCount = 4,
        public int $sharedGameLimit = 16,
        public bool $sharedGamesExcludeCompletedByEither = true,
        public bool $sharedGamesRequireBothPlayed = true,
    ) {
    }
}
