<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Processor;

use AchievementBattle\Admin\Dto\Request\SettingsRequest;
use AchievementBattle\Admin\Mapper\SettingsMapper;
use AchievementBattle\Service\BattleCache;
use AchievementBattle\Service\EditGuard;
use AchievementBattle\Service\Settings;
use AchievementBattle\Shared\Dto\Response\StatusResponse;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Override;

/** @implements ProcessorInterface<SettingsRequest, StatusResponse> */
final readonly class SettingsProcessor implements ProcessorInterface
{
    public function __construct(
        private BattleCache $dashboard,
        private EditGuard $guard,
        private SettingsMapper $mapper,
        private Settings $settings,
    ) {
    }

    /**
     * @param SettingsRequest $data
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws \Symfony\Component\Lock\Exception\LockAcquiringException
     * @throws \Symfony\Component\Lock\Exception\LockConflictedException
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \Random\RandomException
     * @throws \RuntimeException
     * @throws \SodiumException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    #[Override]
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): StatusResponse {
        $this->guard->check();
        $preferences = $this->settings->load();
        $this->mapper->apply($preferences, $data);
        $this->settings->save($preferences);
        $this->dashboard->invalidate();

        return new StatusResponse();
    }
}
