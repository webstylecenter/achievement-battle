<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Mapper;

use AchievementBattle\AppConfig;
use AchievementBattle\Battle\Dto\Response\BattleResponse;
use AchievementBattle\Battle\Dto\Snapshot;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class BattleMapper
{
    public function __construct(
        private AppConfig $config,
        private Connection $db,
        #[Autowire('%env(MERCURE_PUBLIC_URL)%')] private string $hub,
        #[Autowire('%env(VAPID_PUBLIC_KEY)%')] private string $pushKey,
    ) {
    }

    public function response(Snapshot $snapshot): BattleResponse
    {
        $covers = $this->db->fetchAllKeyValue('SELECT id,cover FROM game WHERE cover IS NOT NULL');
        $portraits = array_column($this->config->players(), 'fighterImage', 'key');
        $override = static function (mixed &$value, int|string $key) use ($covers): void {
            if (
                in_array($key, ['image', 'game_image'], true) && is_string($value)
                && preg_match('~^https://cdn\.akamai\.steamstatic\.com/steam/apps/(\d+)/header\.jpg$~', $value, $match)
            ) {
                $value = $covers[$match[1]] ?? $value;
            }
        };
        foreach ($snapshot->players as $player) {
            $player->fighter_image = $portraits[$player->key] ?? '';
            array_walk_recursive($player->recent_games, $override);
            array_walk_recursive($player->rare_achievements, $override);
            array_walk_recursive($player->recent_achievements, $override);
            array_walk_recursive($player->platform_scores, $override);
        }
        array_walk_recursive($snapshot->shared_games, $override);

        return new BattleResponse($snapshot, $this->hub, $this->pushKey);
    }
}
