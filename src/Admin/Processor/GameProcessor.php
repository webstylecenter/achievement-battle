<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Processor;

use AchievementBattle\Admin\Dto\Request\GameRequest;
use AchievementBattle\Admin\EditGuard;
use AchievementBattle\Admin\Mapper\GameMapper;
use AchievementBattle\Entity\Game;
use AchievementBattle\Shared\Dto\Response\StatusResponse;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Doctrine\ORM\EntityManagerInterface;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProcessorInterface<GameRequest, StatusResponse> */
final readonly class GameProcessor implements ProcessorInterface
{
    public function __construct(
        private EditGuard $guard,
        private EntityManagerInterface $em,
        private GameMapper $mapper,
    ) {
    }

    /** @param GameRequest $data */
    #[Override]
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): StatusResponse {
        $this->guard->check();
        $game = $this->em->find(Game::class, $uriVariables['id']) ?? throw new NotFoundHttpException();
        $this->mapper->apply($data, $game);
        $this->em->flush();

        return new StatusResponse();
    }
}
