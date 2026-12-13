<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto\Response;

use AchievementBattle\Admin\Dto\Limits;
use AchievementBattle\Admin\Enum\Setting;

final readonly class SettingResponse
{
    public function __construct(
        public Setting $key,
        public int|float $value,
        public Limits $limits,
        public bool $decimal,
    ) {
    }
}
