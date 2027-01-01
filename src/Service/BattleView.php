<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Admin\Enum\ShowdownMode;
use AchievementBattle\Battle\Dto\Response\BattleResponse;
use AchievementBattle\Battle\Mapper\BattleMapper;
use AchievementBattle\Repositories\GameRepository;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final readonly class BattleView
{
    public function __construct(
        private BattleApplicationService $battle,
        private AppConfig $config,
        private ConsoleAchievementService $console,
        private GameBattleService $gameBattle,
        private GameRepository $games,
        private BattleMapper $mapper,
        private PeriodBattleService $period,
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

        $settings = $this->config->showdown();
        if ($settings->mode === ShowdownMode::Period || $settings->mode === ShowdownMode::YearAndGame) {
            $this->period->enrich($snapshot);
        }

        if (
            $settings->mode->includesGame() && $settings->game !== null
            && !isset($this->config->excludedAppIds()[$settings->game->id])
        ) {
            $snapshot->game_battle = $this->gameBattle->progress($settings->game, $snapshot);
        }

        return $this->mapper->response($this->games->covers(), $this->console->enrich($snapshot));
    }
}
