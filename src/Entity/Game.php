<?php

declare(strict_types=1);

namespace AchievementBattle\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: \AchievementBattle\Repositories\GameRepository::class)]
#[ORM\Table(name: 'game')]
#[ORM\Index(name: 'game_name_id', columns: ['name', 'id'])]
class Game
{
    #[ORM\Column(nullable: true)]
    public ?string $cover = null;

    #[ORM\Column(options: ['default' => false])]
    public bool $checked = false;

    #[ORM\Column(options: ['default' => false])]
    public bool $missing = false;

    #[ORM\Column(options: ['default' => false])]
    public bool $ignored = false;

    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function __construct(
        #[ORM\Id, ORM\Column]
        public private(set) int $id,
        #[ORM\Column]
        public private(set) string $name,
    ) {
    }
}
