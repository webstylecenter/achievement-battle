<?php

declare(strict_types=1);

namespace AchievementBattle;

use DateTimeImmutable;
use DateTimeZone;

final class HistoricalAchievementService
{
    public readonly AchievementPoints $points;

    public function __construct(
        private readonly AppConfig $config,
        private readonly CacheRepository $cache,
    ) {
        $this->points = $config->achievementPoints();
    }

    public function scoreSignature(): string
    {
        return 'battle-history-v2:' . $this->points->signature();
    }

    /**
     * @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    public function enrich(array $snapshot): array
    {
        $players = $snapshot['players'] ?? null;
        $competition = $snapshot['competition'] ?? null;

        if (!is_array($players) || !is_array($competition)) {
            return $snapshot;
        }

        foreach ($players as $index => $player) {
            if (!is_array($player)) {
                continue;
            }

            $playerKey = $player['key'] ?? null;

            if (!is_string($playerKey) || $playerKey === '') {
                continue;
            }

            $score = $this->score($playerKey, $competition);

            $player['week_days'] = $score['week_days'];
            $player['recent_achievements'] = $score['recent_achievements'];
            $players[$index] = $player;

            if ($score['cache_files'] === 0) {
                continue;
            }

            $player['achievement_count'] = $score['battle'];
            $player['lifetime_achievement_count'] = $score['lifetime'];
            $player['completed_games'] = $score['battle_perfect'];
            $player['lifetime_completed_games'] = $score['lifetime_perfect'];
            $player['games_with_achievements'] = $score['games_with_achievements'];
            $player['historical_cache_games'] = $score['cache_files'];
            $player['battle_points'] = $score['points'];
            $player['rare_count'] = $score['rare'];
            $player['unlock_days'] = $score['days'];
            $players[$index] = $player;
        }

        $snapshot['players'] = $players;
        $snapshot['score_signature'] = $this->scoreSignature();

        return $snapshot;
    }

    /**
     * @param array<array-key, mixed> $competition
     * @return array{
     *     battle: int,
     *     lifetime: int,
     *     battle_perfect: int,
     *     lifetime_perfect: int,
     *     games_with_achievements: int,
     *     points: float, rare: int, days: array<string, int>,
     *     week_days: array<string, int>,
     *     recent_achievements: list<array<string, mixed>>,
     *     cache_files: int
     * }
     */
    private function score(string $playerKey, array $competition): array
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
        $cachedNames = $this->cache->read('steam-game-names');
        $names = is_array($cachedNames['names'] ?? null) ? $cachedNames['names'] : [];
        $now = time();
        $start = is_int($competition['timestamp'] ?? null) ? $competition['timestamp'] : null;
        $isSourcePlayer = ($competition['mode'] ?? null) === 'player_created'
            && ($competition['source_player'] ?? null) === $playerKey;
        $excluded = $this->config->excludedAppIds();

        foreach ($this->cachedAchievementAppIds($playerKey) as $appId) {
            if (isset($excluded[$appId])) {
                continue;
            }

            $cached = $this->cache->read(sprintf('achievements-%s-%d', $playerKey, $appId));
            $stats = is_array($cached) && is_array($cached['data'] ?? null)
                ? $cached['data']
                : null;

            if (!is_array($stats)) {
                continue;
            }

            $cacheFiles++;
            $total = is_int($stats['total'] ?? null) ? $stats['total'] : 0;

            if ($total <= 0) {
                continue;
            }

            $gamesWithAchievements++;
            $unlocked = is_int($stats['unlocked'] ?? null) ? $stats['unlocked'] : 0;
            $lifetime += $unlocked;
            $isPerfect = $unlocked === $total;
            $lifetimePerfect += $isPerfect ? 1 : 0;

            $wholeGameCounts = $start === null || $isSourcePlayer;
            $percentages = $unlocked > 0 ? $this->cache->globalPercentages($appId) : [];
            $gamePoints = 0.0;
            $battleUnlocks = 0;
            $achievements = is_array($stats['achievements'] ?? null) ? $stats['achievements'] : [];

            foreach ($achievements as $achievement) {
                if (!is_array($achievement) || ($achievement['achieved'] ?? false) !== true) {
                    continue;
                }

                $unlockTime = is_int($achievement['unlock_time'] ?? null)
                    ? $achievement['unlock_time']
                    : 0;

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

                    $recent[] = [
                        'name' => is_string($achievement['name'] ?? null)
                            ? $achievement['name'] : 'Unknown achievement',
                        'description' => is_string($achievement['description'] ?? null)
                            ? $achievement['description'] : '',
                        'game_name' => is_string($names[$appId] ?? null) ? $names[$appId] : sprintf('App %d', $appId),
                        'game_image' => sprintf('https://cdn.akamai.steamstatic.com/steam/apps/%d/header.jpg', $appId),
                        'unlock_time' => $unlockTime,
                        'platform' => 'pc',
                    ];
                }

                $name = $achievement['api_name'] ?? null;
                $percent = is_string($name) ? ($percentages[$name] ?? null) : null;
                $rare += $percent !== null && $percent <= $this->points->rarePercent ? 1 : 0;

                if ($countsForBattle) {
                    $battleUnlocks++;
                    $gamePoints += $this->points->forUnlock($total, $percent);
                }
            }

            $battle += $wholeGameCounts ? $unlocked : $battleUnlocks;
            $completed = $isPerfect && ($wholeGameCounts || $battleUnlocks > 0);
            $battlePerfect += $completed ? 1 : 0;
            $points += $this->points->forGame($gamePoints, $completed);
        }

        usort($recent, static fn (array $a, array $b): int => $b['unlock_time'] <=> $a['unlock_time']);

        return [
            'recent_achievements' => array_slice($recent, 0, 10),
            'battle' => $battle,
            'lifetime' => $lifetime,
            'battle_perfect' => $battlePerfect,
            'lifetime_perfect' => $lifetimePerfect,
            'games_with_achievements' => $gamesWithAchievements,
            'points' => $points,
            'rare' => $rare,
            'days' => $days,
            'week_days' => $weekDays,
            'cache_files' => $cacheFiles,
        ];
    }

    /** @return list<int> */
    private function cachedAchievementAppIds(string $playerKey): array
    {
        $safePlayerKey = preg_replace('/[^a-zA-Z0-9._-]/', '_', $playerKey);

        if (!is_string($safePlayerKey) || $safePlayerKey === '') {
            return [];
        }

        $pattern = sprintf(
            '%s/var/cache/achievements-%s-*.json',
            rtrim($this->config->rootDirectory(), '/'),
            $safePlayerKey,
        );
        $files = glob($pattern, GLOB_NOSORT);

        if ($files === false) {
            return [];
        }

        $appIds = [];
        $regex = sprintf('/^achievements-%s-(\d+)\.json$/', preg_quote($safePlayerKey, '/'));

        foreach ($files as $file) {
            $matches = [];

            if (preg_match($regex, basename($file), $matches) !== 1) {
                continue;
            }

            $appId = filter_var($matches[1] ?? null, FILTER_VALIDATE_INT);

            if (is_int($appId)) {
                $appIds[] = $appId;
            }
        }

        sort($appIds, SORT_NUMERIC);

        return array_values(array_unique($appIds));
    }
}
