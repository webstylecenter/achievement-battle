<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Provider;

use AchievementBattle\Battle\Dto\Response\BattleResponse;
use AchievementBattle\Battle\Mapper\BattleMapper;
use AchievementBattle\Repositories\GameRepository;
use AchievementBattle\Service\BattleApplicationService;
use AchievementBattle\Service\ConsoleAchievementService;
use AchievementBattle\Service\MonthlyBattleService;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Override;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

/** @implements ProviderInterface<BattleResponse> */
final readonly class BattleProvider implements ProviderInterface
{
    public function __construct(
        private BattleApplicationService $battle,
        private ConsoleAchievementService $console,
        private GameRepository $games,
        private BattleMapper $mapper,
        private MonthlyBattleService $monthly,
    ) {
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    #[Override]
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): BattleResponse
    {
        $snapshot = $this->battle->cachedSnapshot() ?? throw new ServiceUnavailableHttpException();

        $snapshot = $this->monthly->enrich($snapshot);

        return $this->mapper->response($this->games->covers(), $this->console->enrich($snapshot));
    }
}
