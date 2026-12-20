<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Battle\Dto\Achievement;
use AchievementBattle\Battle\Dto\Competition;
use AchievementBattle\Battle\Dto\ExcludedGame;
use AchievementBattle\Battle\Dto\GameProgress;
use AchievementBattle\Battle\Dto\Player;
use AchievementBattle\Battle\Dto\PlayerSync;
use AchievementBattle\Battle\Dto\RecentGame;
use AchievementBattle\Battle\Dto\SharedGame;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Battle\Dto\SteamSync;
use AchievementBattle\Steam\Dto\AchievementData;
use AchievementBattle\Steam\Dto\CachedAchievements;
use AchievementBattle\Steam\Dto\PercentageResponse;
use AchievementBattle\Steam\Dto\PlayerContext;
use AchievementBattle\Steam\Dto\SteamGame;
use AchievementBattle\Steam\Dto\SyncStatus;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

final readonly class BattleService
{
    public function __construct(
        private RecordStore $cache,
        private AppConfig $config,
        private SteamApiClient $steam,
    ) {
    }

    /**
     * @param array<string,PlayerContext> $contexts
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    public function build(array $contexts, SyncStatus $status, SteamSync $sync): Snapshot
    {
        $players = [];
        $scores = [];
        $missing = [];
        $age = $this->config->rarityCacheMaxAgeSeconds();
        foreach ($contexts as $key => $context) {
            $scores[$key] = [];
            $minutes = 0;
            foreach ($context->games as $id => $game) {
                $minutes += $game->playtime_forever ?? 0;
                if (!$sync->complete || !$game->playtime_forever) {
                    continue;
                }
                $data = $this->cache->read("achievements-$key-$id", CachedAchievements::class)?->data;
                if ($data !== null) {
                    $scores[$key][$id] = $data;
                    if (
                        $data->unlocked > 0 && $this->config->rareAchievementCount() > 0
                        && $this->cache->read("global-percentages-$id", PercentageResponse::class, $age) === null
                    ) {
                        $missing[$id] = $id;
                    }
                }
            }
            $players[] = new Player(
                fighter_image: $context->config->fighterImage,
                games_included: count($context->games),
                hours_played: round($minutes / 60),
                key: $key,
                name: $context->config->displayName,
                playtime_minutes: $minutes,
                steam_id: $context->steam_id,
                sync: new PlayerSync(
                    $status->players[$key]->missing,
                    $status->players[$key]->pending,
                ),
            );
        }
        foreach ($this->steam->globalAchievementPercentagesBatch(array_values($missing)) as $id => $response) {
            $this->cache->write("global-percentages-$id", $response);
        }
        foreach ($players as $player) {
            $player->rare_achievements = $this->rareAchievements($contexts[$player->key], $scores[$player->key]);
        }
        $excluded = [];
        foreach ($this->config->excludedAppIds() as $id => $name) {
            $excluded[] = new ExcludedGame($id, $name);
        }
        $snapshot = new Snapshot(
            competition: $this->competition($contexts),
            excluded_games: $excluded,
            generated_at: gmdate(DATE_ATOM),
            players: $players,
            shared_games: $this->sharedGames($contexts, $scores),
            sync: $sync,
        );
        $this->refreshMetadata($contexts, $snapshot);

        return $snapshot;
    }

    /** @param array<string,PlayerContext> $contexts */
    public function refreshMetadata(array $contexts, Snapshot $snapshot): void
    {
        foreach ($snapshot->players as $player) {
            $context = $contexts[$player->key] ?? null;
            if ($context === null) {
                continue;
            }
            $summary = $context->summary;
            $player->account_created = $summary->timecreated ?? $player->account_created;
            $player->steam_name = $summary->personaname ?? $context->config->displayName;
            $player->avatar = $summary->avatarfull ?? '';
            $player->profile_url = $summary->profileurl ?? '';
            $player->recent_games = $this->recentGames($context);
        }
    }

    /** @return list<RecentGame> */
    private function recentGames(PlayerContext $context): array
    {
        $ordered = $context->games;
        uasort($ordered, static fn (SteamGame $a, SteamGame $b): int =>
            ($b->rtime_last_played ?? 0) <=> ($a->rtime_last_played ?? 0));
        $result = [];
        foreach ([...$context->recent, ...$ordered] as $entry) {
            $id = $entry->appid;
            $game = $context->games[$id] ?? null;
            if ($game === null || !$game->playtime_forever || isset($result[$id])) {
                continue;
            }
            $result[$id] = new RecentGame(
                app_id: $id,
                hours: round($game->playtime_forever / 60),
                icon: $game->icon(),
                image: $game->header(),
                last_played: $game->rtime_last_played,
                name: $game->name ?? 'App ' . $id,
            );
            if (count($result) >= $this->config->recentGameCount()) {
                break;
            }
        }

        return array_values($result);
    }

    /**
     * @param array<int,AchievementData> $scores
     * @return list<Achievement>
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    private function rareAchievements(PlayerContext $context, array $scores): array
    {
        $rare = [];
        foreach ($scores as $id => $stats) {
            if (!$stats->unlocked) {
                continue;
            }
            $percentages = $this->cache->globalPercentages($id, $this->config->rarityCacheMaxAgeSeconds());
            foreach ($stats->achievements as $item) {
                $percent = $percentages[$item->api_name ?? ''] ?? null;
                if ($item->achieved && $percent !== null) {
                    $rare[] = new Achievement(
                        game_image: $context->games[$id]->header(),
                        game_name: $context->games[$id]->name,
                        name: $item->name ?? $item->api_name ?? 'Unknown achievement',
                        percentage: $percent,
                        unlock_time: $item->unlock_time,
                    );
                }
            }
        }
        usort($rare, static fn (Achievement $a, Achievement $b): int =>
            ($a->percentage <=> $b->percentage) ?: ($b->unlock_time <=> $a->unlock_time));

        return array_slice($rare, 0, $this->config->rareAchievementCount());
    }

    /**
     * @param array<string,PlayerContext> $contexts
     * @param array<string,array<int,AchievementData>> $scores
     * @return list<SharedGame>
     */
    private function sharedGames(array $contexts, array $scores): array
    {
        [$left, $right] = array_keys($contexts);
        $rows = [];
        foreach ($scores[$left] as $id => $a) {
            $b = $scores[$right][$id] ?? null;
            if ($b === null) {
                continue;
            }
            $one = $contexts[$left]->games[$id];
            $two = $contexts[$right]->games[$id];
            $total = max($a->total, $b->total);
            if (
                !$total
                || ($this->config->sharedGamesRequireBothPlayed()
                    && (!$one->playtime_forever || !$two->playtime_forever))
                || ($this->config->sharedGamesExcludeCompletedByEither()
                    && ($a->unlocked === $a->total || $b->unlocked === $b->total))
            ) {
                continue;
            }
            $rows[] = new SharedGame(
                achievement_total: $total,
                app_id: $id,
                icon: $one->icon(),
                image: $one->header(),
                last_played: max($one->rtime_last_played ?? 0, $two->rtime_last_played ?? 0),
                name: $one->name ?? 'App ' . $id,
                players: [
                    $left => $this->progress($one, $total, $a->unlocked),
                    $right => $this->progress($two, $total, $b->unlocked),
                ],
                winner: $a->unlocked === $b->unlocked ? null : ($a->unlocked > $b->unlocked ? $left : $right),
            );
        }
        usort($rows, static fn (SharedGame $a, SharedGame $b): int =>
            ($b->last_played <=> $a->last_played) ?: strcmp($a->name, $b->name));

        return array_slice($rows, 0, $this->config->sharedGameLimit());
    }

    private function progress(SteamGame $game, int $total, int $unlocked): GameProgress
    {
        return new GameProgress(
            round(($game->playtime_forever ?? 0) / 60),
            round($unlocked * 100 / $total, 1),
            $unlocked,
        );
    }

    /**
     * @param array<string,PlayerContext> $contexts
     * @throws \RuntimeException
     */
    private function competition(array $contexts): Competition
    {
        $mode = $this->config->achievementStartMode();

        if ($mode === 'all_time') {
            return new Competition($mode);
        }

        if ($mode === 'date') {
            $date = $this->config->achievementStartDate();
            $value = $date !== null
                ? DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC'))
                : false;

            if ($value === false) {
                throw new RuntimeException('Unable to parse achievement_start.date.');
            }

            return new Competition(
                mode: $mode,
                source_player: null,
                starts_at: $value->format(DATE_ATOM),
                timestamp: $value->getTimestamp(),
            );
        }

        $playerKey = $this->config->achievementStartPlayerKey();
        $timestamp = $playerKey !== null && isset($contexts[$playerKey])
            ? $contexts[$playerKey]->summary->timecreated
            : null;

        if ($playerKey === null || $timestamp === null || $timestamp <= 0) {
            throw new RuntimeException('Unable to determine the configured player account creation date.');
        }

        return new Competition(
            mode: $mode,
            source_player: $playerKey,
            starts_at: gmdate(DATE_ATOM, $timestamp),
            timestamp: $timestamp,
        );
    }
}
