<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Provider;

use AchievementBattle\Admin\Dto\Response\SettingsResponse;
use AchievementBattle\Admin\Mapper\SettingsMapper;
use AchievementBattle\AppConfig;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Override;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/** @implements ProviderInterface<SettingsResponse> */
final readonly class SettingsProvider implements ProviderInterface
{
    public function __construct(
        private AppConfig $config,
        private CsrfTokenManagerInterface $csrf,
        private SettingsMapper $mapper,
    ) {
    }

    #[Override]
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): SettingsResponse
    {
        return $this->mapper->response(
            $this->config,
            $this->csrf->getToken('edit')->getValue(),
            $this->csrf->getToken('logout')->getValue(),
        );
    }
}
