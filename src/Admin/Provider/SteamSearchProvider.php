<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Provider;

use AchievementBattle\Admin\Dto\Response\SteamChoice;
use AchievementBattle\Service\SteamCatalogue;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Override;

/** @implements ProviderInterface<SteamChoice> */
final readonly class SteamSearchProvider implements ProviderInterface
{
    public function __construct(private SteamCatalogue $catalogue)
    {
    }

    /**
     * @return list<SteamChoice>
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException
     */
    #[Override]
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $term = $operation->getParameters()?->get('term')?->getValue();

        return $this->catalogue->search(is_string($term) ? $term : '');
    }
}
