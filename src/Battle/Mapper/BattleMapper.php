<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Mapper;

use AchievementBattle\Battle\Dto\Response\BattleResponse;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Service\AppConfig;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class BattleMapper
{
    public function __construct(
        private AppConfig $config,
        #[Autowire('%env(MERCURE_PUBLIC_URL)%')] private string $hub,
        #[Autowire('%env(VAPID_PUBLIC_KEY)%')] private string $pushKey,
    ) {
    }

    /** @param array<int,string> $covers */
    public function response(array $covers, Snapshot $snapshot): BattleResponse
    {
        $profiles = array_column($this->config->players(), null, 'key');
        foreach ($snapshot->players as $player) {
            $profile = $profiles[$player->key] ?? null;
            if ($profile !== null) {
                $player->fighter_image = $profile->fighterImage;
                $player->name = $profile->displayName;
                $player->short_name = $profile->shortName;
            }
            foreach ($player->recent_games as $game) {
                $game->image = $this->cover($covers, $game->image);
            }
            foreach ([...$player->rare_achievements, ...$player->recent_achievements] as $item) {
                $item->game_image = $this->cover($covers, $item->game_image);
            }
        }
        foreach ($snapshot->shared_games as $game) {
            $game->image = $this->cover($covers, $game->image) ?? $game->image;
        }

        return new BattleResponse($this->hub, $this->pushKey, $snapshot);
    }

    /** @param array<int,string> $covers */
    private function cover(array $covers, ?string $image): ?string
    {
        $pattern = '~^https://cdn\.akamai\.steamstatic\.com/steam/apps/(\d+)/header\.jpg$~';
        if ($image !== null && preg_match($pattern, $image, $match)) {
            return $covers[(int) $match[1]] ?? $image;
        }

        return $image;
    }
}
