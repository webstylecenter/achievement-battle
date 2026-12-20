<?php

declare(strict_types=1);

namespace AchievementBattle\Entity;

use AchievementBattle\Repositories\BattleRecordRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BattleRecordRepository::class)]
#[ORM\Table(name: 'battle_record')]
class BattleRecord
{
    public function __construct(
        #[ORM\Id, ORM\Column(name: 'record_id', length: 190)]
        public readonly string $key,
        #[ORM\Column(type: 'bigint')]
        public int $modified,
        #[ORM\Column(type: 'text')]
        public string $payload,
    ) {
    }
}
