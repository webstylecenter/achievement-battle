<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Battle\Dto\Achievement;
use AchievementBattle\Battle\Dto\Competition;
use AchievementBattle\Battle\Dto\HistoricalScore;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Steam\Dto\CachedAchievements;
use AchievementBattle\Steam\Dto\GameNames;
use DateTimeImmutable;
use DateTimeZone;

final class HistoricalAchievementService
{
    public readonly AchievementPoints $points;

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function __construct(
        private readonly RecordStore $cache,
        private readonly AppConfig $config,
    ) {
        $this->points = $config->achievementPoints();
    }

    /**
     * @throws \JsonException
     */
    public function scoreSignature(): string
    {
        return 'battle-history-v2:' . $this->points->signature();
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function enrich(Snapshot $snapshot): Snapshot
    {
        $players = $snapshot->players;
        $competition = $snapshot->competition ?? null;

        if ($competition === null) {
            return $snapshot;
        }

        foreach ($players as $player) {
            $playerKey = $player->key;

            if ($playerKey === '') {
                continue;
            }

            $score = $this->score($competition, $playerKey);

            $player->week_days = $score->week_days;
            $player->recent_achievements = $score->recent_achievements;

            if ($score->cache_files === 0) {
                continue;
            }

            $player->achievement_count = $score->battle;
            $player->lifetime_achievement_count = $score->lifetime;
            $player->completed_games = $score->battle_perfect;
            $player->lifetime_completed_games = $score->lifetime_perfect;
            $player->games_with_achievements = $score->games_with_achievements;
            $player->historical_cache_games = $score->cache_files;
            $player->battle_points = $score->points;
            $player->rare_count = $score->rare;
            $player->unlock_days = $score->days;
        }

        $snapshot->score_signature = $this->scoreSignature();

        return $snapshot;
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    private function score(Competition $competition, string $playerKey): HistoricalScore
    {
        $lifetime = 0;
        $battle = 0;
        $lifetimePerfect = 0;
        $battlePerfect = 0;
        $gamesWithAchievements = 0;
        $cacheFiles = 0;
        $points = 0.0;
        $rare = 0;
        $days = [];
        $weekDays = [];
        $timezone = new DateTimeZone('Europe/Amsterdam');
        $weekStart = (new DateTimeImmutable('monday this week 00:00', $timezone))->getTimestamp();
        $recent = [];
        $names = $this->cache->read('steam-game-names', GameNames::class)->names ?? [];
        $now = time();
        $start = $competition->timestamp;
        $isSourcePlayer = ($competition->mode) === 'player_created'
            && ($competition->source_player) === $playerKey;
        $excluded = $this->config->excludedAppIds();

        foreach ($this->cache->records->appIds($playerKey) as $appId) {
            if (isset($excluded[$appId])) {
                continue;
            }

            $cacheKey = sprintf('achievements-%s-%d', $playerKey, $appId);
            $stats = $this->cache->read($cacheKey, CachedAchievements::class)?->data;
            if ($stats === null) {
                continue;
            }

            $cacheFiles++;
            $total = $stats->total;

            if ($total <= 0) {
                continue;
            }

            $gamesWithAchievements++;
            $unlocked = $stats->unlocked;
            $lifetime += $unlocked;
            $isPerfect = $unlocked === $total;
            $lifetimePerfect += $isPerfect ? 1 : 0;

            $wholeGameCounts = $start === null || $isSourcePlayer;
            $percentages = $unlocked > 0 ? $this->cache->globalPercentages($appId) : [];
            $gamePoints = 0.0;
            $battleUnlocks = 0;
            foreach ($stats->achievements as $achievement) {
                if (!$achievement->achieved) {
                    continue;
                }

                $unlockTime = $achievement->unlock_time ?? 0;
                $countsForBattle = $wholeGameCounts || $unlockTime >= $start;
                if ($unlockTime > 0 && $unlockTime <= $now) {
                    if ($unlockTime >= $weekStart) {
                        $localDay = (new DateTimeImmutable('@' . $unlockTime))->setTimezone($timezone)->format('Y-m-d');
                        $weekDays[$localDay] = ($weekDays[$localDay] ?? 0) + 1;
                    }

                    if ($countsForBattle) {
                        $day = gmdate('Y-m-d', $unlockTime);
                        $days[$day] = ($days[$day] ?? 0) + 1;
                    }

                    $recent[] = new Achievement(
                        description: $achievement->description,
                        game_image: sprintf('https://cdn.akamai.steamstatic.com/steam/apps/%d/header.jpg', $appId),
                        game_name: $names[$appId] ?? sprintf('App %d', $appId),
                        name: $achievement->name ?? 'Unknown achievement',
                        unlock_time: $unlockTime,
                    );
                }

                $percent = $percentages[$achievement->api_name ?? ''] ?? null;
                $rare += $percent !== null && $percent <= $this->points->rarePercent ? 1 : 0;

                if ($countsForBattle) {
                    $battleUnlocks++;
                    $gamePoints += $this->points->forUnlock($percent, $total);
                }
            }

            $battle += $wholeGameCounts ? $unlocked : $battleUnlocks;
            $completed = $isPerfect && ($wholeGameCounts || $battleUnlocks > 0);
            $battlePerfect += $completed ? 1 : 0;
            $points += $this->points->forGame($completed, $gamePoints);
        }

        usort($recent, static fn (Achievement $a, Achievement $b): int => $b->unlock_time <=> $a->unlock_time);

        return new HistoricalScore(
            battle: $battle,
            battle_perfect: $battlePerfect,
            cache_files: $cacheFiles,
            days: $days,
            games_with_achievements: $gamesWithAchievements,
            lifetime: $lifetime,
            lifetime_perfect: $lifetimePerfect,
            points: $points,
            rare: $rare,
            recent_achievements: array_slice($recent, 0, 10),
            week_days: $weekDays,
        );
    }
}
