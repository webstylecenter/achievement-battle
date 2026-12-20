<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Admin\Dto\FeaturedGame;
use AchievementBattle\Battle\Dto\GameBattle;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Repositories\GameRepository;
use AchievementBattle\Steam\Dto\CachedAchievements;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class GameBattleService
{
    public function __construct(
        private RecordStore $cache,
        private SteamCatalogue $catalogue,
        private AppConfig $config,
        private GameRepository $games,
        private SnapshotStore $store,
    ) {
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException
     */
    public function select(?int $id): FeaturedGame
    {
        if ($id === null || isset($this->config->excludedAppIds()[$id])) {
            throw new BadRequestHttpException('Select a non-ignored game.');
        }
        $selected = $this->config->showdown()->game;
        if ($selected?->id === $id) {
            return $selected;
        }

        $local = $this->games->byId($id);
        if ($local !== null) {
            $total = 0;
            foreach ($this->store->load()->players ?? $this->config->players() as $player) {
                $total = max($total, $this->record($id, $player->key)->data->total ?? 0);
            }
            if ($total > 0) {
                return new FeaturedGame($id, $local->name, $total);
            }
        }

        return $this->catalogue->game($id);
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function progress(FeaturedGame $game, Snapshot $snapshot): GameBattle
    {
        $players = [];
        $total = 0;
        foreach ($snapshot->players as $player) {
            $record = $this->record($game->id, $player->key);
            $players[$player->key] = $record?->data->unlocked ?? 0;
            $total = max($total, $record?->data->total ?? 0);
        }

        return new GameBattle(
            image: $this->games->byId($game->id)->cover
                ?? "https://cdn.akamai.steamstatic.com/steam/apps/{$game->id}/header.jpg",
            name: $game->name,
            players: $players,
            total: $total ?: $game->total,
        );
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    private function record(int $id, string $key): ?CachedAchievements
    {
        return $this->cache->read("achievements-$key-$id", CachedAchievements::class);
    }
}
