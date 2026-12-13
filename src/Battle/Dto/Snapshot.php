<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final class Snapshot
{
    /** @var array<string, list<array<string,mixed>>> */
    public array $platform_monthly_histories = [];
    public ?ScoreSettings $score_settings = null;
    public ?PlayStationSync $playstation_sync = null;

    /**
     * @param list<Player> $players
     * @param list<array<string,mixed>> $shared_games
     * @param list<array<string,mixed>> $excluded_games
     * @param list<array<string,mixed>> $monthly_history
     */
    public function __construct(
        public array $players,
        public ?string $generated_at = null,
        public ?Competition $competition = null,
        public ?SteamSync $sync = null,
        public array $shared_games = [],
        public array $excluded_games = [],
        public ?string $score_signature = null,
        public ?Month $monthly_competition = null,
        public array $monthly_history = [],
    ) {
    }
}
