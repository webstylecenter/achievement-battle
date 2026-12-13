<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Processor;

use AchievementBattle\Admin\Dto\Request\SettingsRequest;
use AchievementBattle\Admin\EditGuard;
use AchievementBattle\Admin\Mapper\SettingsMapper;
use AchievementBattle\Admin\Settings;
use AchievementBattle\Shared\Dto\Response\StatusResponse;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Override;

/** @implements ProcessorInterface<SettingsRequest, StatusResponse> */
final readonly class SettingsProcessor implements ProcessorInterface
{
    public function __construct(
        private EditGuard $guard,
        private Settings $settings,
        private SettingsMapper $mapper,
    ) {
    }

    /** @param SettingsRequest $data */
    #[Override]
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): StatusResponse {
        $this->guard->check();
        $preferences = $this->settings->load();
        $this->mapper->apply($data, $preferences);
        $this->settings->save($preferences);

        return new StatusResponse();
    }
}
