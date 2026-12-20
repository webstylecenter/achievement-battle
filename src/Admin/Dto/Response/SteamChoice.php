<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto\Response;

final readonly class SteamChoice
{
    public function __construct(public int $id, public string $name)
    {
    }
}
