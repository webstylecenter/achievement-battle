<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Mapper;

use AchievementBattle\Admin\Dto\Request\GameRequest;
use AchievementBattle\Admin\Dto\Response\GameResponse;
use AchievementBattle\Admin\Images;
use AchievementBattle\Entity\Game;

final readonly class GameMapper
{
    public function __construct(private Images $images)
    {
    }

    public function response(Game $game): GameResponse
    {
        return new GameResponse($game->id, $game->name, $game->ignored, $game->missing, $game->cover);
    }

    public function apply(GameRequest $request, Game $game): void
    {
        if ($request->cover !== null) {
            $game->cover = $this->images->store($request->cover);
        } elseif ($request->reset) {
            $game->cover = null;
        }
        $game->ignored = $request->ignored;
    }
}
