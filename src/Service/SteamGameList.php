<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Steam\Dto\SteamGame;

final class SteamGameList
{
    /**
     * @param list<SteamGame> $owned
     * @param list<SteamGame> $recent
     * @return array<int, SteamGame>
     */
    public static function merge(array $owned, array $recent): array
    {
        $games = [];
        foreach ([...$owned, ...$recent] as $game) {
            $id = $game->appid;
            if ($id <= 0) {
                continue;
            }

            // Steam can report playtime before ownership and omit the last-played timestamp.
            $previous = $games[$id] ?? null;
            $games[$id] = $previous === null ? $game : new SteamGame(
                appid: $id,
                img_icon_url: $previous->img_icon_url ?? $game->img_icon_url,
                name: $previous->name ?? $game->name,
                playtime_2weeks: self::latest($previous->playtime_2weeks, $game->playtime_2weeks),
                playtime_forever: self::latest($previous->playtime_forever, $game->playtime_forever),
                rtime_last_played: self::latest($previous->rtime_last_played, $game->rtime_last_played),
            );
        }

        return $games;
    }

    private static function latest(?int $first, ?int $second): ?int
    {
        if ($first === null || $second === null) {
            return $first ?? $second;
        }

        return max($first, $second);
    }
}
