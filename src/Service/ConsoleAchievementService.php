<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Admin\Enum\Period;
use AchievementBattle\Battle\Dto\Achievement;
use AchievementBattle\Battle\Dto\PeriodScore;
use AchievementBattle\Battle\Dto\PlatformScore;
use AchievementBattle\Battle\Dto\PlayStationSync;
use AchievementBattle\Battle\Dto\Player;
use AchievementBattle\Battle\Dto\RecentGame;
use AchievementBattle\Battle\Dto\ScoreSettings;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Console\Dto\ConsoleGame;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class ConsoleAchievementService
{
    private readonly AchievementPoints $points;

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function __construct(private readonly RecordStore $cache, private readonly AppConfig $config)
    {
        $this->points = $config->achievementPoints();
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function enrich(Snapshot $snapshot): Snapshot
    {
        $players = $snapshot->players;

        $import = $this->cache->console();
        $importModifiedAt = $this->cache->records->modifiedAt('console-achievements');
        $sync = $import?->sync->playstation ?? [];
        $lastSuccessTimes = [];
        $missingPlayers = [];
        $unknownSync = false;
        $period = $snapshot->period_competition ?? null;
        $periodStart = $period?->starts_at;
        $periodEnd = $period?->ends_at;
        $competition = $snapshot->competition;
        $buckets = [];

        foreach ($players as $player) {
            $key = $player->key;
            $sources = ['pc' => $this->pcScore($player)];
            $start = $competition?->timestamp;

            if (
                $competition?->mode === 'player_created'
                && $competition->source_player === $key
            ) {
                $start = null;
            }

            // Legacy import files may still contain Xbox data, which is intentionally ignored.
            $games = $import->accounts[$key]->playstation ?? null;
            $score = $this->consoleScore(
                games: $games ?? [],
                history: $period->history ?? Period::Month,
                periodEnd: $periodEnd,
                periodStart: $periodStart,
                platform: 'playstation',
                start: $start,
            );
            $buckets[$key] = $score->periodBuckets;
            $score->imported = $games !== null;
            $sources['playstation'] = $score;

            if ($games === null) {
                $missingPlayers[] = $key;
            } else {
                $successfulAt = $this->timestamp($sync[$key] ?? null);

                if ($successfulAt === null && $sync === [] && is_int($importModifiedAt) && $importModifiedAt > 0) {
                    // Older production imports did not save per-player sync timestamps.
                    $successfulAt = $importModifiedAt;
                }

                if ($successfulAt !== null) {
                    $lastSuccessTimes[] = $successfulAt;
                } else {
                    $unknownSync = true;
                }
            }

            $player->platform_scores = $sources;
        }

        $snapshot->score_settings = new ScoreSettings(
            completion_bonus: $this->points->completionBonus,
            rare_percent: $this->points->rarePercent,
            size_threshold: $this->points->sizeThreshold,
        );
        $history = $snapshot->period_history;
        $snapshot->platform_period_histories = ['pc' => $history];

        $rows = [];

        foreach ($history as $row) {
            $bucket = $row->starts_at;
            $scores = [];

            foreach ($players as $player) {
                $key = $player->key;
                $scores[$key] = $buckets[$key][$bucket] ?? 0;
            }

            $rows[] = new PeriodScore($row->ends_at, $scores, $row->starts_at);
        }

        $snapshot->platform_period_histories['playstation'] = $rows;
        $lastSuccess = $lastSuccessTimes === [] ? null : min($lastSuccessTimes);
        $snapshot->playstation_sync = new PlayStationSync(
            last_success_at: $lastSuccess !== null ? gmdate(DATE_ATOM, $lastSuccess) : null,
            missing_players: $missingPlayers,
            stale: $unknownSync || ($lastSuccess !== null && $lastSuccess < time() - 86400),
        );

        return $snapshot;
    }

    private function pcScore(Player $player): PlatformScore
    {
        return new PlatformScore(
            achievement_count: $player->achievement_count,
            battle_points: $player->battle_points ?? 0,
            completed_games: $player->completed_games,
            games_with_achievements: $player->games_with_achievements,
            hours_played: $player->hours_played,
            lifetime_achievement_count: $player->lifetime_achievement_count,
            lifetime_completed_games: $player->lifetime_completed_games,
            period_achievement_count: $player->period_achievement_count,
            playtime_minutes: $player->playtime_minutes,
            rare_achievements: $player->rare_achievements,
            rare_count: $player->rare_count ?? 0,
            recent_achievements: $player->recent_achievements,
            recent_games: $player->recent_games,
            unlock_days: $player->unlock_days,
            week_days: $player->week_days,
            weekly_achievements_per_hour: $player->weekly_achievements_per_hour,
        );
    }

    /**
     * @param list<ConsoleGame> $games
     * @throws \DateMalformedStringException
     */
    private function consoleScore(
        array $games,
        Period $history,
        ?int $periodEnd,
        ?int $periodStart,
        string $platform,
        ?int $start,
    ): PlatformScore {
        $score = new PlatformScore();
        $seen = [];
        $seenGames = [];
        $now = time();
        $timezone = new DateTimeZone('Europe/Amsterdam');
        $weekStart = (new DateTimeImmutable('monday this week 00:00', $timezone))->getTimestamp();

        foreach ($games as $game) {
            $gameId = $game->id;
            if ($gameId === '' || isset($seenGames[$gameId])) {
                continue;
            }

            $seenGames[$gameId] = true;
            $gameName = $game->name ?? 'Unknown game';
            $image = $this->safeImage($game->image);
            $total = max(0, $game->total ?? 0);
            $achievements = $game->achievements;
            $unlocked = 0;
            $battleUnlocked = 0;
            $gamePoints = 0.0;
            $lastUnlocked = 0;

            foreach ($achievements as $achievement) {
                $achievementId = $achievement->id;
                $unlockedAt = $this->timestamp($achievement->unlocked_at);

                if (
                    $achievementId === ''
                    || ($unlockedAt !== null && ($unlockedAt <= 0 || $unlockedAt > $now))
                ) {
                    continue;
                }

                $identity = $gameId . ':' . $achievementId;

                if (isset($seen[$identity])) {
                    continue;
                }

                $seen[$identity] = true;
                $unlocked++;
                $score->lifetime_achievement_count++;
                $countsForBattle = $start === null || ($unlockedAt !== null && $unlockedAt >= $start);
                $battleUnlocked += $countsForBattle ? 1 : 0;
                $score->achievement_count += $countsForBattle ? 1 : 0;

                if ($unlockedAt !== null) {
                    if ($countsForBattle) {
                        $day = gmdate('Y-m-d', $unlockedAt);
                        $score->unlock_days[$day] = ($score->unlock_days[$day] ?? 0) + 1;
                    }

                    $lastUnlocked = max($lastUnlocked, $unlockedAt);
                    $score->recent_achievements[] = new Achievement(
                        description: $achievement->description,
                        game_image: $this->safeImage($achievement->image) ?: $image,
                        game_name: $gameName,
                        name: $achievement->name ?? $achievementId,
                        platform: $platform,
                        unlock_time: $unlockedAt,
                    );

                    if (
                        $periodStart !== null
                        && $periodEnd !== null
                        && $unlockedAt >= $periodStart
                        && $unlockedAt < $periodEnd
                    ) {
                        $score->period_achievement_count++;
                    }

                    $date = (new DateTimeImmutable('@' . $unlockedAt))->setTimezone($timezone);
                    if ($unlockedAt >= $weekStart) {
                        $localDay = $date->format('Y-m-d');
                        $score->week_days[$localDay] = ($score->week_days[$localDay] ?? 0) + 1;
                    }

                    $bucket = $history->start($date)->getTimestamp();
                    $score->periodBuckets[$bucket] = ($score->periodBuckets[$bucket] ?? 0) + 1;
                }
                $rarity = $achievement->rarity_percentage;

                $percent = $rarity !== null && $rarity >= 0 && $rarity <= 100
                    ? (float) $rarity
                    : null;

                if ($countsForBattle && $total > 0) {
                    $gamePoints += $this->points->forUnlock($percent, $total);
                }

                if ($percent !== null) {
                    $score->rare_count += $percent <= $this->points->rarePercent ? 1 : 0;
                    $score->rare_achievements[] = new Achievement(
                        game_image: $image,
                        game_name: $gameName,
                        name: $achievement->name ?? $achievementId,
                        percentage: $percent,
                        platform: $platform,
                        unlock_time: $unlockedAt ?? 0,
                    );
                }
            }

            $score->battle_points += $this->points->forGame($total > 0 && $unlocked === $total, $gamePoints);

            if ($total > 0 || $unlocked > 0) {
                $score->games_with_achievements++;
            }

            if ($total > 0 && $unlocked === $total) {
                $score->lifetime_completed_games++;

                if ($start === null || $battleUnlocked > 0) {
                    $score->completed_games++;
                }
            }

            if ($lastUnlocked > 0) {
                $score->recent_games[] = new RecentGame(
                    hours: null,
                    icon: '',
                    image: $image,
                    last_played: $lastUnlocked,
                    name: $gameName,
                    platform: $platform,
                );
            }
        }

        usort(
            $score->recent_achievements,
            static fn (Achievement $a, Achievement $b): int => $b->unlock_time <=> $a->unlock_time,
        );
        $score->recent_achievements = array_slice($score->recent_achievements, 0, 10);
        usort(
            $score->recent_games,
            static fn (RecentGame $a, RecentGame $b): int => $b->last_played <=> $a->last_played,
        );
        $score->recent_games = array_slice($score->recent_games, 0, $this->config->recentGameCount());
        usort(
            $score->rare_achievements,
            static fn (Achievement $a, Achievement $b): int => ($a->percentage <=> $b->percentage)
                ?: ($b->unlock_time <=> $a->unlock_time),
        );
        $score->rare_achievements = array_slice(
            $score->rare_achievements,
            0,
            $this->config->rareAchievementCount(),
        );

        return $score;
    }

    private function timestamp(int|string|null $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (!is_string($value) || $value === '' || !preg_match('/(Z|[+-]\d{2}:\d{2})$/', $value)) {
            return null;
        }

        try {
            return (new DateTimeImmutable($value))->getTimestamp();
        } catch (Throwable) {
            return null;
        }
    }

    private function safeImage(?string $image): string
    {
        if (!is_string($image) || !filter_var($image, FILTER_VALIDATE_URL)) {
            return '';
        }

        return parse_url($image, PHP_URL_SCHEME) === 'https' ? $image : '';
    }
}
