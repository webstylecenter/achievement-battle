<?php

declare(strict_types=1);

use AchievementBattle\SteamGameList;

require_once dirname(__DIR__) . '/src/SteamGameList.php';

$indiana = ['appid' => 2677660, 'name' => 'Indiana Jones', 'playtime_forever' => 7];
$owned = ['appid' => 42, 'playtime_forever' => 80, 'rtime_last_played' => 123];
$games = SteamGameList::merge([$owned], [
    $indiana,
    ['appid' => 42, 'playtime_forever' => 90],
    ['appid' => 42, 'playtime_forever' => 70],
]);

if (count($games) !== 2 || $games[2677660] !== $indiana) {
    throw new RuntimeException('Each game must appear once, including recent-only games.');
}

if ($games[42]['playtime_forever'] !== 90 || $games[42]['rtime_last_played'] !== 123) {
    throw new RuntimeException('Overlapping responses must retain the latest playtime and timestamp.');
}

if (SteamGameList::merge([$owned], []) !== [42 => $owned]) {
    throw new RuntimeException('An empty recent list must preserve the library.');
}
