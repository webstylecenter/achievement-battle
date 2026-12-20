<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Mapper;

use AchievementBattle\Admin\Dto\Request\GameRequest;
use AchievementBattle\Admin\Dto\Response\GameResponse;
use AchievementBattle\Entity\Game;
use AchievementBattle\Service\Images;

final readonly class GameMapper
{
    public function __construct(private Images $images)
    {
    }

    public function response(Game $game): GameResponse
    {
        return new GameResponse(
            checked: $game->checked,
            cover: $game->cover,
            id: $game->id,
            ignored: $game->ignored,
            missing: $game->missing,
            name: $game->name,
        );
    }

    /**
     * @throws \Random\RandomException
     * @throws \RuntimeException
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    public function apply(Game $game, GameRequest $request): void
    {
        if ($request->cover !== null) {
            $game->cover = $this->images->store($request->cover);
        } elseif ($request->reset) {
            $game->cover = null;
        }
        $game->ignored = $request->ignored;
    }
}
