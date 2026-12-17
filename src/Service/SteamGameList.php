<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Steam\Dto\SteamGame;

final class SteamGameList
{
    /**
     * @param list<SteamGame> $owned
     * @param list<SteamGame> $recent
     * @return array<int,SteamGame>
     */
    public static function merge(array $owned, array $recent): array
    {
        $games = [];
        foreach ([...$owned, ...$recent] as $game) {
            if ($game->appid <= 0) {
                continue;
            }

            $previous = $games[$game->appid] ?? null;
            $games[$game->appid] = $previous === null ? $game : new SteamGame(
                appid: $game->appid,
                img_icon_url: $previous->img_icon_url ?? $game->img_icon_url,
                name: $previous->name ?? $game->name,
                playtime_forever: max($previous->playtime_forever, $game->playtime_forever),
                rtime_last_played: max($previous->rtime_last_played, $game->rtime_last_played),
            );
        }

        return $games;
    }
}
