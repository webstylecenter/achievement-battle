<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Provider;

use AchievementBattle\Admin\Dto\Response\GameResponse;
use AchievementBattle\Admin\Mapper\GameMapper;
use AchievementBattle\Entity\Game;
use ApiPlatform\Doctrine\Orm\State\CollectionProvider;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** @implements ProviderInterface<GameResponse> */
final readonly class GameCollectionProvider implements ProviderInterface
{
    public function __construct(
        #[Autowire(service: 'api_platform.doctrine.orm.state.collection_provider')]
        private CollectionProvider $collection,
        private GameMapper $mapper,
    ) {
    }

    /**
     * @return list<GameResponse>
     * @throws \Doctrine\DBAL\Exception
     * @throws \LogicException
     */
    #[Override]
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $items = [];
        foreach ($this->collection->provide($operation, $uriVariables, $context) as $game) {
            if (!$game instanceof Game) {
                throw new \LogicException('Expected a Game.');
            }
            $items[] = $this->mapper->response($game);
        }

        return $items;
    }
}
