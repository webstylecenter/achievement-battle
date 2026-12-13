<?php

declare(strict_types=1);

namespace AchievementBattle\Api;

use AchievementBattle\AppConfig;
use AchievementBattle\BattleApplicationService;
use AchievementBattle\ConsoleAchievementService;
use AchievementBattle\MonthlyBattleService;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/** @implements ProviderInterface<BattleResponse> */
final readonly class BattleProvider implements ProviderInterface
{
    public function __construct(
        private BattleApplicationService $battle,
        private MonthlyBattleService $monthly,
        private ConsoleAchievementService $console,
        private AppConfig $config,
        private Connection $db,
        #[Autowire('%env(MERCURE_PUBLIC_URL)%')] private string $hub,
        #[Autowire('%env(VAPID_PUBLIC_KEY)%')] private string $pushKey,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): BattleResponse
    {
        $snapshot = $this->battle->cachedSnapshot() ?? throw new ServiceUnavailableHttpException();
        $snapshot = $this->console->enrich($this->monthly->enrich($snapshot));
        $covers = $this->db->fetchAllKeyValue('SELECT id,cover FROM game WHERE cover IS NOT NULL');
        $portraits = array_column($this->config->players(), 'fighter_image', 'key');
        if (is_array($snapshot['players'] ?? null)) {
            foreach ($snapshot['players'] as &$player) {
                if (is_array($player) && is_string($player['key'] ?? null)) {
                    $player['fighter_image'] = $portraits[$player['key']] ?? '';
                }
            }
            unset($player);
        }

        array_walk_recursive($snapshot, static function (mixed &$value, int|string $key) use ($covers): void {
            if (
                in_array($key, ['image', 'game_image'], true) && is_string($value)
                && preg_match('~^https://cdn\.akamai\.steamstatic\.com/steam/apps/(\d+)/header\.jpg$~', $value, $match)
            ) {
                $value = $covers[$match[1]] ?? $value;
            }
        });

        return new BattleResponse($snapshot, $this->hub, $this->pushKey);
    }
}
