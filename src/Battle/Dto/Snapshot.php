<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

use AchievementBattle\Shared\Dto\StoredRecord;

final class Snapshot implements StoredRecord
{
    /** @var array<string,list<MonthScore>> */
    public array $platform_monthly_histories = [];
    public ?ScoreSettings $score_settings = null;
    public ?PlayStationSync $playstation_sync = null;

    public function __construct(
        /** @var list<Player> */
        public array $players,
        public ?Competition $competition = null,
        /** @var list<ExcludedGame> */
        public array $excluded_games = [],
        public ?string $generated_at = null,
        public ?Month $monthly_competition = null,
        /** @var list<MonthScore> */
        public array $monthly_history = [],
        public ?string $score_signature = null,
        /** @var list<SharedGame> */
        public array $shared_games = [],
        public ?SteamSync $sync = null,
    ) {
    }
}
