<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Admin\Enum\Setting;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Battle\Dto\SteamSync;
use AchievementBattle\Battle\Dto\UnavailableGame;
use AchievementBattle\Steam\Dto\AchievementData;
use AchievementBattle\Steam\Dto\CachedAchievements;
use AchievementBattle\Steam\Dto\Cooldown;
use AchievementBattle\Steam\Dto\Failure;
use AchievementBattle\Steam\Dto\FetchResult;
use AchievementBattle\Steam\Dto\GameNames;
use AchievementBattle\Steam\Dto\PendingGame;
use AchievementBattle\Steam\Dto\PlayerContext;
use AchievementBattle\Steam\Dto\PlayerStatus;
use AchievementBattle\Steam\Dto\SyncStatus;
use RuntimeException;

final class IncrementalBattleService
{
    private const RATE_LIMIT_KEY = 'steam-rate-limit';

    public function __construct(
        private readonly BattleService $battle,
        private readonly RecordStore $cache,
        private readonly AppConfig $config,
        private readonly SteamApiClient $steam,
        private readonly SnapshotStore $store,
    ) {
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    public function refresh(): Snapshot
    {
        $snapshot = $this->store->load();
        $cooldownUntil = $this->cooldownUntil();

        if ($cooldownUntil !== null && $snapshot !== null) {
            $snapshot->sync = ($snapshot->sync ?? new SteamSync())->withCooldown($cooldownUntil);

            return $snapshot;
        }

        $contexts = $this->contexts();
        $queue = $this->queue($contexts);
        $processed = 0;
        $temporarilyUnavailable = 0;
        $rateLimited = false;

        foreach (array_slice($queue, 0, $this->maxGamesPerRun()) as $item) {
            $result = $this->steam->fetchAchievements($item->app_id, $item->steam_id);

            if ($result->rate_limited) {
                $cooldownUntil = $this->startCooldown();
                $rateLimited = true;
                break;
            }

            if ($result->private) {
                throw new RuntimeException(sprintf(
                    'Steam achievement data for %s is private. Set Game details to Public on Steam.',
                    $item->player_key,
                ));
            }

            if ($result->data !== null) {
                $this->cache->write(
                    $this->achievementCacheKey($item->app_id, $item->player_key),
                    new CachedAchievements($result->data, $item->fingerprint),
                );
                $this->cache->records->delete($this->failureCacheKey($item->app_id, $item->player_key));
                $processed++;
            } elseif ($this->recordFailure($item, $result)) {
                $temporarilyUnavailable++;
            }

            $delay = $this->config->steamBatchDelayMilliseconds();

            if ($delay > 0) {
                usleep($delay * 1000);
            }
        }

        $status = $this->status($contexts);
        $sync = new SteamSync(
            complete: $status->pending === 0,
            initial_complete: $status->missing === 0,
            missing_games: $status->missing,
            pending_games: $status->pending,
            processed_this_run: $processed,
            rate_limited: $rateLimited,
            rate_limited_until: $cooldownUntil,
            temporarily_unavailable_this_run: $temporarilyUnavailable,
            unavailable_games: count($status->unavailable),
            unavailable_items: $status->unavailable,
        );

        if ($status->pending > 0 && $snapshot !== null && ($snapshot->sync->initial_complete ?? true)) {
            $this->battle->refreshMetadata($contexts, $snapshot);
            $snapshot->sync = $sync;
        } else {
            $snapshot = $this->battle->build($contexts, $status, $sync);
        }

        return $snapshot;
    }

    /**
     * @return array<string,PlayerContext>
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    private function contexts(): array
    {
        $contexts = [];
        $names = $this->cache->read('steam-game-names', GameNames::class)->names ?? [];
        $excluded = $this->config->excludedAppIds();
        foreach ($this->config->players() as $player) {
            $steamId = $player->profileType === 'vanity'
                ? $this->steam->resolveVanityUrl($player->profile)
                : $player->profile;
            $games = [];
            $owned = $this->steam->ownedGames($steamId);
            $recent = $this->steam->recentlyPlayedGames(max(10, $this->config->recentGameCount()), $steamId);
            foreach (SteamGameList::merge($owned, $recent) as $game) {
                if ($game->name !== null && $game->name !== '') {
                    $names[$game->appid] = $game->name;
                }
                if (!isset($excluded[$game->appid])) {
                    $games[$game->appid] = $game;
                }
            }
            $contexts[$player->key] = new PlayerContext(
                config: $player,
                games: $games,
                recent: $recent,
                steam_id: $steamId,
                summary: $this->steam->playerSummary($steamId),
            );
        }
        $this->cache->write('steam-game-names', new GameNames($names));

        return $contexts;
    }

    /**
     * @param array<string,PlayerContext> $contexts
     * @return list<PendingGame>
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    private function queue(array $contexts): array
    {
        $queue = [];
        foreach ($contexts as $key => $context) {
            foreach ($context->games as $id => $game) {
                if (($game->playtime_forever ?? 0) <= 0) {
                    continue;
                }
                $cached = $this->cache->read($this->achievementCacheKey($id, $key), CachedAchievements::class);
                if (!$this->cacheMatches($cached, $game->fingerprint())) {
                    $queue[] = new PendingGame(
                        app_id: $id,
                        fingerprint: $game->fingerprint(),
                        last_played: $game->rtime_last_played ?? 0,
                        name: $game->name ?? 'App ' . $id,
                        player_key: $key,
                        steam_id: $context->steam_id,
                    );
                }
            }
        }
        usort($queue, static fn (PendingGame $a, PendingGame $b): int => $b->last_played <=> $a->last_played);

        return $queue;
    }

    /**
     * @param array<string,PlayerContext> $contexts
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    private function status(array $contexts): SyncStatus
    {
        $status = new SyncStatus();
        foreach ($contexts as $key => $context) {
            $player = new PlayerStatus();
            foreach ($context->games as $id => $game) {
                if (($game->playtime_forever ?? 0) <= 0) {
                    continue;
                }
                $cached = $this->cache->read($this->achievementCacheKey($id, $key), CachedAchievements::class);
                if (!$this->cacheMatches($cached, $game->fingerprint())) {
                    ++$player->pending;
                    if ($cached === null) {
                        ++$player->missing;
                    }
                } elseif ($cached?->unavailable) {
                    $status->unavailable[] = new UnavailableGame(
                        app_id: $id,
                        name: $game->name ?? 'App ' . $id,
                        player_key: $key,
                        reason: $cached->last_error ?? 'Steam returned no usable achievement data.',
                        retry_after: $cached->retry_after ?? 0,
                    );
                }
            }
            $status->players[$key] = $player;
            $status->pending += $player->pending;
            $status->missing += $player->missing;
        }

        return $status;
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    private function recordFailure(PendingGame $item, FetchResult $result): bool
    {
        $key = $this->failureCacheKey($item->app_id, $item->player_key);
        $cached = $this->cache->read($key, Failure::class);
        $attempts = $cached?->fingerprint === $item->fingerprint ? $cached->attempts + 1 : 1;
        $this->cache->write($key, new Failure(
            attempts: $attempts,
            fingerprint: $item->fingerprint,
            last_attempt_at: time(),
            last_error: $result->reason,
            last_status: $result->status,
        ));
        if ($attempts < $this->failuresBeforeTemporarySkip()) {
            return false;
        }
        $keyData = $this->achievementCacheKey($item->app_id, $item->player_key);
        $existing = $this->cache->read($keyData, CachedAchievements::class);
        $this->cache->write($keyData, new CachedAchievements(
            data: $existing->data ?? new AchievementData(),
            game_fingerprint: $item->fingerprint,
            last_error: $result->reason,
            last_status: $result->status,
            retry_after: time() + $this->unavailableRetrySeconds(),
            unavailable: true,
        ));
        $this->cache->records->delete($key);

        return true;
    }

    private function cacheMatches(?CachedAchievements $cached, string $fingerprint): bool
    {
        return $cached?->game_fingerprint === $fingerprint
            && (!$cached->unavailable || $cached->retry_after > time());
    }

    private function achievementCacheKey(int $appId, string $playerKey): string
    {
        return sprintf('achievements-%s-%d', $playerKey, $appId);
    }

    private function failureCacheKey(int $appId, string $playerKey): string
    {
        return sprintf('achievement-failure-%s-%d', $playerKey, $appId);
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    private function maxGamesPerRun(): int
    {
        return (int) $this->config->number(Setting::SteamMaxGamesPerRun);
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    private function cooldownSeconds(): int
    {
        return (int) $this->config->number(Setting::SteamRateLimitCooldownSeconds);
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    private function failuresBeforeTemporarySkip(): int
    {
        return (int) $this->config->number(Setting::SteamFailuresBeforeSkip);
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    private function unavailableRetrySeconds(): int
    {
        return (int) $this->config->number(Setting::SteamUnavailableRetrySeconds);
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    private function cooldownUntil(): ?int
    {
        $until = $this->cache->read(self::RATE_LIMIT_KEY, Cooldown::class)?->until;

        return $until !== null && $until > time() ? $until : null;
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    private function startCooldown(): int
    {
        $until = time() + $this->cooldownSeconds();
        $this->cache->write(self::RATE_LIMIT_KEY, new Cooldown($until));

        return $until;
    }
}
