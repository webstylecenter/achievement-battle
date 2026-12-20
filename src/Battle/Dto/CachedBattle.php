<?php

declare(strict_types=1);

namespace AchievementBattle\Battle\Dto;

final readonly class CachedBattle
{
    public string $etag;

    public function __construct(public string $json)
    {
        $this->etag = hash('sha256', $json);
    }
}
