<?php

declare(strict_types=1);

namespace AchievementBattle\Tests;

use AchievementBattle\Service\SteamGameList;
use AchievementBattle\Steam\Dto\SteamGame;
use PHPUnit\Framework\TestCase;

final class SteamGameListTest extends TestCase
{
    public function testRecentGamesAreIncludedOnceWithoutLosingOwnedMetadata(): void
    {
        $indiana = new SteamGame(appid: 2677660, name: 'Indiana Jones', playtime_forever: 7);
        $owned = new SteamGame(appid: 42, name: 'Test', playtime_forever: 80, rtime_last_played: 123);
        $games = SteamGameList::merge([$owned], [
            $indiana,
            new SteamGame(appid: 42, playtime_2weeks: 15, playtime_forever: 90),
            new SteamGame(appid: 42, playtime_2weeks: 10, playtime_forever: 70),
            new SteamGame(appid: 0),
        ]);

        self::assertCount(2, $games);
        self::assertSame($indiana, $games[2677660]);
        self::assertSame('Test', $games[42]->name);
        self::assertSame(90, $games[42]->playtime_forever);
        self::assertSame(15, $games[42]->playtime_2weeks);
        self::assertSame(123, $games[42]->rtime_last_played);
    }

    public function testEmptyRecentListPreservesOwnedGames(): void
    {
        $owned = new SteamGame(appid: 42);
        self::assertSame([42 => $owned], SteamGameList::merge([$owned], []));
    }
}
