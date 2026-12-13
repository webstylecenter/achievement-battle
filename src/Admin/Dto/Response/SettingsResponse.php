<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto\Response;

final readonly class SettingsResponse
{
    /**
     * @param list<SettingResponse> $fields
     * @param list<PortraitResponse> $portraits
     */
    public function __construct(
        public string $language,
        public array $fields,
        public array $portraits,
        public bool $hasKey,
        public string $token,
        public string $logout,
    ) {
    }
}
