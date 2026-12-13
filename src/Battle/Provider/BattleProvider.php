<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Provider;

use AchievementBattle\BattleApplicationService;
use AchievementBattle\Battle\Dto\Response\BattleResponse;
use AchievementBattle\Battle\Mapper\BattleMapper;
use AchievementBattle\ConsoleAchievementService;
use AchievementBattle\MonthlyBattleService;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Override;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/** @implements ProviderInterface<BattleResponse> */
final readonly class BattleProvider implements ProviderInterface
{
    public function __construct(
        private BattleApplicationService $battle,
        private MonthlyBattleService $monthly,
        private ConsoleAchievementService $console,
        private BattleMapper $mapper,
    ) {
    }

    #[Override]
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): BattleResponse
    {
        $snapshot = $this->battle->cachedSnapshot() ?? throw new ServiceUnavailableHttpException();

        return $this->mapper->response($this->console->enrich($this->monthly->enrich($snapshot)));
    }
}
