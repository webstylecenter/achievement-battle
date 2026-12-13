<?php

declare(strict_types=1);

namespace AchievementBattle\Entity;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'game')]
#[ApiResource(operations: [
    new GetCollection(
        uriTemplate: '/admin/games',
        order: ['name' => 'ASC', 'id' => 'ASC'],
        paginationItemsPerPage: 25,
        security: "is_granted('ROLE_ADMIN')",
        parameters: [
            'name' => new QueryParameter(filter: new PartialSearchFilter()),
            'ignored' => new QueryParameter(
                filter: new ExactFilter(),
                schema: ['type' => 'boolean'],
                castToNativeType: true,
            ),
            'missing' => new QueryParameter(
                filter: new ExactFilter(),
                schema: ['type' => 'boolean'],
                castToNativeType: true,
            ),
        ],
    ),
])]
class Game
{
    #[ORM\Column(nullable: true)]
    private ?string $cover = null;

    #[ORM\Column(nullable: true)]
    private ?bool $missing = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $ignored = false;

    public function __construct(
        #[ORM\Id, ORM\Column]
        private int $id,
        #[ORM\Column]
        private string $name,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCover(): ?string
    {
        return $this->cover;
    }

    public function setCover(?string $cover): void
    {
        $this->cover = $cover;
    }

    public function setMissing(?bool $missing): void
    {
        $this->missing = $missing;
    }

    public function getMissing(): ?bool
    {
        return $this->missing;
    }

    public function isIgnored(): bool
    {
        return $this->ignored;
    }

    public function setIgnored(bool $ignored): void
    {
        $this->ignored = $ignored;
    }
}
