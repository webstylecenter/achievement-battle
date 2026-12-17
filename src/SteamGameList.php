<?php

declare(strict_types=1);

namespace AchievementBattle;

final class SteamGameList
{
    /**
     * @param list<array<string, mixed>> $owned
     * @param list<array<string, mixed>> $recent
     * @return array<int, array<string, mixed>>
     */
    public static function merge(array $owned, array $recent): array
    {
        $games = [];

        foreach (array_merge($owned, $recent) as $game) {
            $id = $game['appid'] ?? null;

            if (!is_int($id) || $id <= 0) {
                continue;
            }

            // Recent games can appear before ownership and often omit the last-played timestamp.
            if (isset($games[$id])) {
                foreach (['playtime_forever', 'playtime_2weeks', 'rtime_last_played'] as $field) {
                    $value = $game[$field] ?? null;
                    $previous = $games[$id][$field] ?? null;

                    if (is_int($value) && (!is_int($previous) || $value > $previous)) {
                        $games[$id][$field] = $value;
                    }
                }
            }

            $games[$id] = ($games[$id] ?? []) + $game;
        }

        return $games;
    }
}
