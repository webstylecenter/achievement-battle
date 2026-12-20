<?php

declare(strict_types=1);

namespace AchievementBattle\Notification\Dto;

use AchievementBattle\Notification\Dto\Request\SubscriptionRequest;
use AchievementBattle\Notification\Dto\Response\SubscriptionResponse;
use AchievementBattle\Notification\Processor\SubscriptionProcessor;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Post;

#[ApiResource(
    operations: [
        new Post(uriTemplate: '/subscriptions', read: false, status: 200),
        new Post(
            uriTemplate: '/admin/subscriptions/test',
            read: false,
            status: 200,
            security: "is_granted('ROLE_ADMIN')",
            name: 'admin_push_test',
        ),
        new Delete(uriTemplate: '/subscriptions', read: false, status: 200, deserialize: true, serialize: true),
    ],
    input: SubscriptionRequest::class,
    output: SubscriptionResponse::class,
    processor: SubscriptionProcessor::class,
)]
final class SubscriptionDto
{
}
