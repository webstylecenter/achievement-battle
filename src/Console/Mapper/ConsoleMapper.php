<?php

declare(strict_types=1);

namespace AchievementBattle\Console\Mapper;

use AchievementBattle\Console\Dto\ConsoleAccount;
use AchievementBattle\Console\Dto\ConsoleImport;
use AchievementBattle\Console\Dto\ConsoleSync;
use RuntimeException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final readonly class ConsoleMapper
{
    public function __construct(private DenormalizerInterface $serializer)
    {
    }

    /**
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function map(string $json): ConsoleImport
    {
        $items = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($items) || !$items) {
            throw new RuntimeException('Invalid console import.');
        }
        $sync = null;
        $accounts = [];
        foreach ($items as $key => $account) {
            if ($key === '_sync') {
                $sync = $this->serializer->denormalize($account, ConsoleSync::class, 'json');
            } elseif (is_string($key) && is_array($account)) {
                $accounts[$key] = $this->serializer->denormalize($account, ConsoleAccount::class, 'json');
            }
        }

        return new ConsoleImport($accounts, $sync);
    }
}
