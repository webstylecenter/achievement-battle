<?php

declare(strict_types=1);

namespace AchievementBattle\Entity;

use AchievementBattle\Repositories\BattleUnlockRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BattleUnlockRepository::class)]
#[ORM\Table(name: 'battle_unlock')]
#[ORM\Index(name: 'unlock_time', columns: ['player', 'platform', 'earned', 'game_id'])]
#[ORM\Index(name: 'unlock_game', columns: ['player', 'platform', 'game_id'])]
class BattleUnlock
{
    public function __construct(
        #[ORM\Column(length: 512)]
        public readonly string $achievement,
        #[ORM\Column(type: 'bigint')]
        public readonly int $earned,
        #[ORM\Id, ORM\Column(length: 64, options: ['fixed' => true])]
        public readonly string $fingerprint,
        #[ORM\Column(name: 'game_id', length: 190)]
        public readonly string $gameId,
        #[ORM\Column(length: 24)]
        public readonly string $platform,
        #[ORM\Column(length: 64)]
        public readonly string $player,
    ) {
    }
}
