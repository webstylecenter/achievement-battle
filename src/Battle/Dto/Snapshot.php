<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

use AchievementBattle\Shared\Dto\StoredRecord;

final class Snapshot implements StoredRecord
{
    /** @var array<string,list<PeriodScore>> */
    public array $platform_period_histories = [];
    public ?GameBattle $game_battle = null;
    public ?ScoreSettings $score_settings = null;
    public ?PlayStationSync $playstation_sync = null;

    public function __construct(
        /** @var list<Player> */
        public array $players,
        public ?Competition $competition = null,
        /** @var list<ExcludedGame> */
        public array $excluded_games = [],
        public ?string $generated_at = null,
        public ?PeriodWindow $period_competition = null,
        /** @var list<PeriodScore> */
        public array $period_history = [],
        public ?string $score_signature = null,
        /** @var list<SharedGame> */
        public array $shared_games = [],
        public ?SteamSync $sync = null,
    ) {
    }
}
