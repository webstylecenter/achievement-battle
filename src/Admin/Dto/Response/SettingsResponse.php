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
        public array $fields,
        public bool $hasKey,
        public string $language,
        public string $logout,
        public array $portraits,
        public string $token,
    ) {
    }
}
