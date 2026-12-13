<?php

declare(strict_types=1);

namespace AchievementBattle;

use DateTimeImmutable;
use DateTimeZone;
use JsonException;
use RuntimeException;
use Throwable;

final class ConsoleAchievementService
{
    private readonly AchievementPoints $points;

    public function __construct(private readonly AppConfig $config, private readonly ?CacheRepository $cache = null)
    {
        $this->points = $config->achievementPoints();
    }

    /**
     * @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    public function enrich(array $snapshot): array
    {
        $players = $snapshot['players'] ?? null;

        if (!is_array($players)) {
            return $snapshot;
        }

        $import = $this->cache === null ? $this->loadImport() : ($this->cache->read('console-achievements') ?? []);
        $importModifiedAt = $this->cache !== null
            ? $this->cache->modifiedAt('console-achievements')
            : @filemtime($this->config->rootDirectory() . '/var/import/console-achievements.json');
        $metadata = $import['_sync'] ?? null;
        $sync = is_array($metadata) && is_array($metadata['playstation'] ?? null) ? $metadata['playstation'] : [];
        $lastSuccessTimes = [];
        $missingPlayers = [];
        $unknownSync = false;
        $month = $snapshot['monthly_competition'] ?? null;
        $monthStart = is_array($month) ? $this->timestamp($month['starts_at'] ?? null) : null;
        $monthEnd = is_array($month) ? $this->timestamp($month['ends_at'] ?? null) : null;
        $competition = is_array($snapshot['competition'] ?? null) ? $snapshot['competition'] : [];
        $buckets = [];

        foreach ($players as $index => $player) {
            if (!is_array($player) || !is_string($player['key'] ?? null)) {
                continue;
            }

            $key = $player['key'];
            $playerImports = is_array($import[$key] ?? null) ? $import[$key] : [];
            $sources = ['pc' => $this->pcScore($player)];
            $start = is_int($competition['timestamp'] ?? null) ? $competition['timestamp'] : null;

            if (
                ($competition['mode'] ?? null) === 'player_created'
                && ($competition['source_player'] ?? null) === $key
            ) {
                $start = null;
            }

            // Legacy import files may still contain Xbox data, which is intentionally ignored.
            $games = $playerImports['playstation'] ?? null;
            $score = $this->consoleScore(
                is_array($games) ? $games : [],
                'playstation',
                $start,
                $monthStart,
                $monthEnd,
            );
            $buckets[$key] = $score['month_buckets'];
            unset($score['month_buckets']);
            $score['imported'] = is_array($games);
            $sources['playstation'] = $score;

            if (!is_array($games)) {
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

            $player['platform_scores'] = $sources;
            $players[$index] = $player;
        }

        $snapshot['players'] = $players;
        $snapshot['score_settings'] = [
            'rare_percent' => $this->points->rarePercent,
            'size_threshold' => $this->points->sizeThreshold,
            'completion_bonus' => $this->points->completionBonus,
        ];
        $history = is_array($snapshot['monthly_history'] ?? null) ? $snapshot['monthly_history'] : [];
        $snapshot['platform_monthly_histories'] = ['pc' => $history];

        $rows = [];

        foreach ($history as $row) {
            if (!is_array($row) || !is_string($row['starts_at'] ?? null)) {
                continue;
            }

            $bucket = $this->timestamp($row['starts_at']);

            if ($bucket === null) {
                continue;
            }

            $scores = [];

            foreach ($players as $player) {
                if (!is_array($player) || !is_string($player['key'] ?? null)) {
                    continue;
                }

                $key = $player['key'];
                $scores[$key] = $buckets[$key][$bucket] ?? 0;
            }

            $rows[] = [
                'starts_at' => $row['starts_at'],
                'ends_at' => $row['ends_at'] ?? '',
                'players' => $scores,
            ];
        }

        $snapshot['platform_monthly_histories']['playstation'] = $rows;
        $lastSuccess = $lastSuccessTimes === [] ? null : min($lastSuccessTimes);
        $snapshot['playstation_sync'] = [
            'last_success_at' => $lastSuccess !== null ? gmdate(DATE_ATOM, $lastSuccess) : null,
            'stale' => $unknownSync || ($lastSuccess !== null && $lastSuccess < time() - 86400),
            'missing_players' => $missingPlayers,
        ];

        return $snapshot;
    }

    /**
     * @return array<string, mixed>
     */
    private function loadImport(): array
    {
        $path = $this->config->rootDirectory() . '/var/import/console-achievements.json';

        if (!is_file($path)) {
            return [];
        }

        if (!is_readable($path)) {
            throw new RuntimeException(
                'Console achievements import is not readable by PHP. Check var/import permissions.',
            );
        }

        $contents = @file_get_contents($path);

        if (!is_string($contents)) {
            throw new RuntimeException('Unable to read console achievements import.');
        }

        try {
            $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            error_log('Invalid console achievement import: ' . $exception->getMessage());
            return [];
        }

        if (!is_array($data)) {
            return [];
        }

        $players = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && is_array($value)) {
                $players[$key] = $value;
            }
        }

        return $players;
    }

    /**
     * @param array<array-key, mixed> $player
     * @return array<string, mixed>
     */
    private function pcScore(array $player): array
    {
        return [
            'achievement_count' => $player['achievement_count'] ?? 0,
            'lifetime_achievement_count' => $player['lifetime_achievement_count'] ?? 0,
            'completed_games' => $player['completed_games'] ?? 0,
            'lifetime_completed_games' => $player['lifetime_completed_games'] ?? 0,
            'games_with_achievements' => $player['games_with_achievements'] ?? 0,
            'hours_played' => $player['hours_played'] ?? 0,
            'playtime_minutes' => $player['playtime_minutes'] ?? null,
            'weekly_achievements_per_hour' => $player['weekly_achievements_per_hour'] ?? null,
            'monthly_achievement_count' => $player['monthly_achievement_count'] ?? 0,
            'battle_points' => $player['battle_points'] ?? 0,
            'rare_count' => $player['rare_count'] ?? 0,
            'unlock_days' => $player['unlock_days'] ?? [],
            'week_days' => $player['week_days'] ?? [],
            'rare_achievements' => $player['rare_achievements'] ?? [],
            'recent_games' => $player['recent_games'] ?? [],
            'recent_achievements' => $player['recent_achievements'] ?? [],
            'imported' => true,
        ];
    }

    /**
     * @param array<mixed> $games
     * @return array{
     *     achievement_count: int,
     *     lifetime_achievement_count: int,
     *     completed_games: int,
     *     lifetime_completed_games: int,
     *     games_with_achievements: int,
     *     hours_played: int,
     *     monthly_achievement_count: int,
     *     battle_points: float, rare_count: int, unlock_days: array<string, int>,
     *     week_days: array<string, int>,
     *     month_buckets: array<int, int>,
     *     rare_achievements: list<array<string, mixed>>,
     *     recent_achievements: list<array<string, mixed>>,
     *     recent_games: list<array<string, mixed>>
     * }
     */
    private function consoleScore(
        array $games,
        string $platform,
        ?int $start,
        ?int $monthStart,
        ?int $monthEnd,
    ): array {
        $score = [
            'achievement_count' => 0,
            'lifetime_achievement_count' => 0,
            'completed_games' => 0,
            'lifetime_completed_games' => 0,
            'games_with_achievements' => 0,
            'hours_played' => 0,
            'monthly_achievement_count' => 0,
            'month_buckets' => [],
            'battle_points' => 0.0,
            'rare_count' => 0,
            'unlock_days' => [],
            'week_days' => [],
            'rare_achievements' => [],
            'recent_games' => [],
            'recent_achievements' => [],
        ];
        $seen = [];
        $seenGames = [];
        $now = time();
        $timezone = new DateTimeZone('Europe/Amsterdam');
        $weekStart = (new DateTimeImmutable('monday this week 00:00', $timezone))->getTimestamp();

        foreach ($games as $game) {
            if (!is_array($game)) {
                continue;
            }

            $gameId = $game['id'] ?? null;

            if (!is_string($gameId) || $gameId === '' || isset($seenGames[$gameId])) {
                continue;
            }

            $seenGames[$gameId] = true;
            $gameName = is_string($game['name'] ?? null) ? $game['name'] : 'Unknown game';
            $image = $this->safeImage($game['image'] ?? null);
            $total = is_int($game['total'] ?? null) ? max(0, $game['total']) : 0;
            $achievements = is_array($game['achievements'] ?? null) ? $game['achievements'] : [];
            $unlocked = 0;
            $battleUnlocked = 0;
            $gamePoints = 0.0;
            $lastUnlocked = 0;

            foreach ($achievements as $achievement) {
                if (!is_array($achievement)) {
                    continue;
                }

                $achievementId = $achievement['id'] ?? null;
                $unlockedAt = $this->timestamp($achievement['unlocked_at'] ?? null);

                if (
                    !is_string($achievementId)
                    || $achievementId === ''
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
                $score['lifetime_achievement_count']++;
                $countsForBattle = $start === null || ($unlockedAt !== null && $unlockedAt >= $start);
                $battleUnlocked += $countsForBattle ? 1 : 0;
                $score['achievement_count'] += $countsForBattle ? 1 : 0;

                if ($unlockedAt !== null) {
                    if ($countsForBattle) {
                        $day = gmdate('Y-m-d', $unlockedAt);
                        $score['unlock_days'][$day] = ($score['unlock_days'][$day] ?? 0) + 1;
                    }

                    $lastUnlocked = max($lastUnlocked, $unlockedAt);
                    $score['recent_achievements'][] = [
                        'name' => is_string($achievement['name'] ?? null) ? $achievement['name'] : $achievementId,
                        'description' => is_string($achievement['description'] ?? null)
                            ? $achievement['description'] : '',
                        'game_name' => $gameName,
                        'game_image' => $this->safeImage($achievement['image'] ?? null) ?: $image,
                        'unlock_time' => $unlockedAt,
                        'platform' => $platform,
                    ];

                    if (
                        $monthStart !== null
                        && $monthEnd !== null
                        && $unlockedAt >= $monthStart
                        && $unlockedAt < $monthEnd
                    ) {
                        $score['monthly_achievement_count']++;
                    }

                    $date = (new DateTimeImmutable('@' . $unlockedAt))->setTimezone($timezone);
                    if ($unlockedAt >= $weekStart) {
                        $localDay = $date->format('Y-m-d');
                        $score['week_days'][$localDay] = ($score['week_days'][$localDay] ?? 0) + 1;
                    }

                    $bucket = $date->modify('first day of this month')->setTime(0, 0, 0)->getTimestamp();
                    $score['month_buckets'][$bucket] = ($score['month_buckets'][$bucket] ?? 0) + 1;
                }
                $rarity = $achievement['rarity_percentage'] ?? null;

                $percent = (is_int($rarity) || is_float($rarity)) && $rarity >= 0 && $rarity <= 100
                    ? (float) $rarity
                    : null;

                if ($countsForBattle && $total > 0) {
                    $gamePoints += $this->points->forUnlock($total, $percent);
                }

                if ($percent !== null) {
                    $score['rare_count'] += $percent <= $this->points->rarePercent ? 1 : 0;
                    $score['rare_achievements'][] = [
                        'game_name' => $gameName,
                        'game_image' => $image,
                        'name' => is_string($achievement['name'] ?? null) ? $achievement['name'] : $achievementId,
                        'percentage' => $percent,
                        'unlock_time' => $unlockedAt ?? 0,
                        'platform' => $platform,
                    ];
                }
            }

            $score['battle_points'] += $this->points->forGame($gamePoints, $total > 0 && $unlocked === $total);

            if ($total > 0 || $unlocked > 0) {
                $score['games_with_achievements']++;
            }

            if ($total > 0 && $unlocked === $total) {
                $score['lifetime_completed_games']++;

                if ($start === null || $battleUnlocked > 0) {
                    $score['completed_games']++;
                }
            }

            if ($lastUnlocked > 0) {
                $score['recent_games'][] = [
                    'name' => $gameName,
                    'image' => $image,
                    'icon' => '',
                    'hours' => null,
                    'last_played' => $lastUnlocked,
                    'platform' => $platform,
                ];
            }
        }

        usort(
            $score['recent_achievements'],
            static fn (array $a, array $b): int => $b['unlock_time'] <=> $a['unlock_time'],
        );
        $score['recent_achievements'] = array_slice($score['recent_achievements'], 0, 10);
        usort(
            $score['recent_games'],
            static fn (array $a, array $b): int => $b['last_played'] <=> $a['last_played'],
        );
        $score['recent_games'] = array_slice($score['recent_games'], 0, $this->config->recentGameCount());
        usort(
            $score['rare_achievements'],
            static fn (array $a, array $b): int => ($a['percentage'] <=> $b['percentage'])
                ?: ($b['unlock_time'] <=> $a['unlock_time']),
        );
        $score['rare_achievements'] = array_slice(
            $score['rare_achievements'],
            0,
            $this->config->rareAchievementCount(),
        );

        return $score;
    }

    private function timestamp(mixed $value): ?int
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

    private function safeImage(mixed $image): string
    {
        if (!is_string($image) || !filter_var($image, FILTER_VALIDATE_URL)) {
            return '';
        }

        return parse_url($image, PHP_URL_SCHEME) === 'https' ? $image : '';
    }
}
