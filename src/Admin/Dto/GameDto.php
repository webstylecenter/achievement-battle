<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto;

use AchievementBattle\Admin\Dto\Request\GameRequest;
use AchievementBattle\Admin\Dto\Response\GameResponse;
use AchievementBattle\Admin\Dto\Response\SteamChoice;
use AchievementBattle\Admin\Processor\GameProcessor;
use AchievementBattle\Admin\Provider\GameCollectionProvider;
use AchievementBattle\Admin\Provider\SteamSearchProvider;
use AchievementBattle\Entity\Game;
use AchievementBattle\Shared\Dto\Response\StatusResponse;
use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Doctrine\Orm\Filter\PartialSearchFilter;
use ApiPlatform\Doctrine\Orm\State\Options;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;

#[ApiResource(operations: [
    new GetCollection(
        uriTemplate: '/admin/games',
        output: GameResponse::class,
        provider: GameCollectionProvider::class,
        stateOptions: new Options(entityClass: Game::class),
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
    new GetCollection(
        uriTemplate: '/admin/steam-search',
        output: SteamChoice::class,
        provider: SteamSearchProvider::class,
        security: "is_granted('ROLE_ADMIN')",
        parameters: ['term' => new QueryParameter(required: true)],
    ),
    new Post(
        uriTemplate: '/admin/games/{id}',
        requirements: ['id' => '\d+'],
        inputFormats: ['multipart' => ['multipart/form-data']],
        input: GameRequest::class,
        output: StatusResponse::class,
        processor: GameProcessor::class,
        read: false,
        status: 200,
        security: "is_granted('ROLE_ADMIN')",
    ),
])]
final class GameDto
{
    #[ApiProperty(identifier: true)]
    public int $id;
}
