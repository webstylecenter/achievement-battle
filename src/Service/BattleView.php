<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Battle\Dto\Response\BattleResponse;
use AchievementBattle\Battle\Mapper\BattleMapper;
use AchievementBattle\Repositories\GameRepository;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final readonly class BattleView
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
    public function build(): BattleResponse
    {
        $snapshot = $this->battle->cachedSnapshot() ?? throw new ServiceUnavailableHttpException();

        $snapshot = $this->monthly->enrich($snapshot);

        return $this->mapper->response($this->games->covers(), $this->console->enrich($snapshot));
    }
}
