<?php

declare(strict_types=1);

use AchievementBattle\Battle\Dto\BattleConfig;
use AchievementBattle\Battle\Dto\PlayerConfig;

// Keys identify historical records and PSN accounts. Display names can change independently.
return new BattleConfig(
    excludedAppIds: [1454400 => 'Cookie Clicker'],
    players: [
        new PlayerConfig(
            displayName: 'Peter van Dam',
            fighterImage: '/assets/fighters/left.webp',
            key: 'peter',
            profile: 'webstylecenter',
            profileType: 'vanity',
            shortName: 'Peter',
        ),
        new PlayerConfig(
            displayName: 'Florian',
            fighterImage: '/assets/fighters/right.webp',
            key: 'florian',
            profile: '76561198704122893',
            profileType: 'steamid',
            shortName: 'Florian',
        ),
    ],
);
