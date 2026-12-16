<?php

declare(strict_types=1);

namespace AchievementBattle\Admin\Dto;

use AchievementBattle\Admin\Dto\Request\SettingsRequest;
use AchievementBattle\Admin\Dto\Response\SettingsResponse;
use AchievementBattle\Admin\Processor\SettingsProcessor;
use AchievementBattle\Admin\Provider\SettingsProvider;
use AchievementBattle\Shared\Dto\Response\StatusResponse;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;

#[ApiResource(operations: [
    new Get(
        uriTemplate: '/admin/settings',
        output: SettingsResponse::class,
        provider: SettingsProvider::class,
        security: "is_granted('ROLE_ADMIN')",
    ),
    new Post(
        uriTemplate: '/admin/settings',
        inputFormats: ['multipart' => ['multipart/form-data']],
        input: SettingsRequest::class,
        output: StatusResponse::class,
        processor: SettingsProcessor::class,
        status: 200,
        read: false,
        security: "is_granted('ROLE_ADMIN')",
    ),
])]
final class SettingsDto
{
}
