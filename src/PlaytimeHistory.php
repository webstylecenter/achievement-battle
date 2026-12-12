<?php

declare(strict_types=1);

namespace AchievementBattle;

final class PlaytimeHistory
{
    private const WEEK = 604800;
    private const BASELINE_TOLERANCE = 7200;

    public function __construct(private readonly CacheRepository $cache)
    {
    }

    /**
     * @param array<string, mixed> $snapshot
     * @return array<string, mixed>
     */
    public function enrich(array $snapshot): array
    {
        $sync = $snapshot['sync'] ?? null;
        $players = $snapshot['players'] ?? null;
        $generatedAt = $snapshot['generated_at'] ?? null;

        if (
            !is_array($sync) || ($sync['complete'] ?? false) !== true
            || ($sync['rate_limited'] ?? false) === true
            || !is_array($players) || !is_string($generatedAt)
        ) {
            return $snapshot;
        }

        $now = strtotime($generatedAt);

        if ($now === false) {
            return $snapshot;
        }

        $signature = hash('sha256', serialize($snapshot['excluded_games'] ?? []));

        foreach ($players as $index => $player) {
            if (!is_array($player)) {
                continue;
            }

            $id = $player['steam_id'] ?? null;
            $minutes = $player['playtime_minutes'] ?? null;
            $achievements = $player['lifetime_achievement_count'] ?? null;

            if (!is_string($id) || !is_int($minutes) || !is_int($achievements)) {
                continue;
            }

            $key = 'playtime-history-' . $id . '-' . $signature;
            $stored = $this->cache->read($key);
            $history = $stored['samples'] ?? [];
            $samples = [];
            $baseline = null;

            foreach (is_array($history) ? $history : [] as $sample) {
                if (
                    !is_array($sample) || !is_int($sample['timestamp'] ?? null)
                    || !is_int($sample['minutes'] ?? null) || !is_int($sample['achievements'] ?? null)
                ) {
                    continue;
                }

                $timestamp = $sample['timestamp'];

                if ($timestamp < $now - self::WEEK - self::BASELINE_TOLERANCE || $timestamp >= $now) {
                    continue;
                }

                if (
                    $timestamp <= $now - self::WEEK
                    && ($baseline === null || $timestamp > $baseline['timestamp'])
                ) {
                    $baseline = [
                        'timestamp' => $timestamp,
                        'minutes' => $sample['minutes'],
                        'achievements' => $sample['achievements'],
                    ];
                }

                // Keep one sample per hour, bounded to a week plus tolerance.
                $samples[intdiv($timestamp, 3600)] = $sample;
            }

            $player['weekly_achievements_per_hour'] = null;

            if ($baseline !== null) {
                $played = $minutes - $baseline['minutes'];
                $earned = $achievements - $baseline['achievements'];

                if ($played > 0 && $earned >= 0) {
                    $player['weekly_achievements_per_hour'] = $earned * 60 / $played;
                }
            }

            $samples[intdiv($now, 3600)] = [
                'timestamp' => $now,
                'minutes' => $minutes,
                'achievements' => $achievements,
            ];
            $this->cache->write($key, ['samples' => array_values($samples)]);
            $players[$index] = $player;
        }

        $snapshot['players'] = $players;

        return $snapshot;
    }
}
