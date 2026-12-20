<?php

declare(strict_types=1);

namespace AchievementBattle\Steam\Dto;

final readonly class SteamGame
{
    public function __construct(
        public int $appid,
        public ?string $img_icon_url = null,
        public ?string $name = null,
        public ?int $playtime_forever = null,
        public ?int $rtime_last_played = null,
        public ?int $playtime_2weeks = null,
    ) {
    }

    public function fingerprint(): string
    {
        return sprintf('%d:%d', $this->playtime_forever ?? 0, $this->rtime_last_played ?? 0);
    }

    public function icon(): string
    {
        return !$this->img_icon_url ? '' : sprintf(
            'https://media.steampowered.com/steamcommunity/public/images/apps/%d/%s.jpg',
            $this->appid,
            rawurlencode($this->img_icon_url),
        );
    }

    public function header(): string
    {
        return sprintf('https://cdn.akamai.steamstatic.com/steam/apps/%d/header.jpg', $this->appid);
    }
}
