<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Battle\Dto\PlaytimeSample;
use AchievementBattle\Battle\Dto\PlaytimeSamples;
use AchievementBattle\Battle\Dto\Snapshot;

final class PlaytimeHistory
{
    private const WEEK = 604800;
    private const BASELINE_TOLERANCE = 7200;

    public function __construct(private readonly RecordStore $cache)
    {
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function enrich(Snapshot $snapshot): Snapshot
    {
        $sync = $snapshot->sync ?? null;
        $players = $snapshot->players;
        $generatedAt = $snapshot->generated_at ?? null;

        if (!$sync?->complete || $sync->rate_limited || $generatedAt === null) {
            return $snapshot;
        }

        $now = strtotime($generatedAt);

        if ($now === false) {
            return $snapshot;
        }

        $signature = hash('sha256', serialize(array_map(
            static fn ($game) => ['app_id' => $game->app_id, 'name' => $game->name],
            $snapshot->excluded_games,
        )));

        foreach ($players as $player) {
            $id = $player->steam_id;
            $minutes = $player->playtime_minutes;
            $achievements = $player->lifetime_achievement_count;

            if ($id === '' || $minutes === null) {
                continue;
            }

            $key = 'playtime-history-' . $id . '-' . $signature;
            $stored = $this->cache->read($key, PlaytimeSamples::class);
            $history = $stored->samples ?? [];
            $samples = [];
            $baseline = null;

            foreach ($history as $sample) {
                $timestamp = $sample->timestamp;
                if ($timestamp < $now - self::WEEK - self::BASELINE_TOLERANCE || $timestamp >= $now) {
                    continue;
                }

                if (
                    $timestamp <= $now - self::WEEK
                    && ($baseline === null || $timestamp > $baseline->timestamp)
                ) {
                    $baseline = $sample;
                }

                // Keep one sample per hour, bounded to a week plus tolerance.
                $samples[intdiv($timestamp, 3600)] = $sample;
            }

            $player->weekly_achievements_per_hour = null;

            if ($baseline !== null) {
                $played = $minutes - $baseline->minutes;
                $earned = $achievements - $baseline->achievements;

                if ($played > 0 && $earned >= 0) {
                    $player->weekly_achievements_per_hour = $earned * 60 / $played;
                }
            }

            $samples[intdiv($now, 3600)] = new PlaytimeSample($achievements, $minutes, $now);
            $this->cache->write($key, new PlaytimeSamples(array_values($samples)));
        }


        return $snapshot;
    }
}
