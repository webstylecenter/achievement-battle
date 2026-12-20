<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto\Response;

use AchievementBattle\Admin\Dto\Showdown;

final readonly class SettingsResponse
{
    /**
     * @param list<SettingResponse> $fields
     * @param list<PortraitResponse> $portraits
     */
    public function __construct(
        public array $fields,
        public bool $hasKey,
        public string $language,
        public string $logout,
        public array $portraits,
        public Showdown $showdown,
        public string $token,
    ) {
    }
}
