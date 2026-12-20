<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Processor;

use AchievementBattle\Admin\Dto\Request\GameRequest;
use AchievementBattle\Admin\Mapper\GameMapper;
use AchievementBattle\Repositories\GameRepository;
use AchievementBattle\Service\EditGuard;
use AchievementBattle\Shared\Dto\Response\StatusResponse;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProcessorInterface<GameRequest, StatusResponse> */
final readonly class GameProcessor implements ProcessorInterface
{
    public function __construct(
        private GameRepository $games,
        private EditGuard $guard,
        private GameMapper $mapper,
    ) {
    }

    /**
     * @param GameRequest $data
     * @throws \Doctrine\DBAL\Exception
     * @throws \Random\RandomException
     * @throws \RuntimeException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     */
    #[Override]
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): StatusResponse {
        $this->guard->check();
        $id = filter_var($uriVariables['id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($id) || $id <= 0) {
            throw new NotFoundHttpException();
        }
        $game = $this->games->byId($id) ?? throw new NotFoundHttpException();
        $this->mapper->apply($game, $data);
        $this->games->save();

        return new StatusResponse();
    }
}
