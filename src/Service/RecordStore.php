<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Console\Dto\ConsoleImport;
use AchievementBattle\Console\Mapper\ConsoleMapper;
use AchievementBattle\Repositories\BattleRecordRepository;
use AchievementBattle\Repositories\GameRepository;
use AchievementBattle\Shared\Dto\StoredRecord;
use AchievementBattle\Steam\Dto\CachedAchievements;
use AchievementBattle\Steam\Dto\GameNames;
use AchievementBattle\Steam\Dto\PercentageResponse;
use Symfony\Component\Serializer\SerializerInterface;

final readonly class RecordStore
{
    public function __construct(
        private ConsoleMapper $console,
        private GameRepository $games,
        private UnlockLedger $ledger,
        public BattleRecordRepository $records,
        private SerializerInterface $serializer,
    ) {
    }

    /**
     * @template T of StoredRecord
     * @param class-string<T> $type
     * @return T|null
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function read(string $key, string $type, ?int $maxAgeSeconds = null): ?object
    {
        $json = $this->records->read($key, $maxAgeSeconds);

        return $json === null ? null : $this->serializer->deserialize($json, $type, 'json');
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function console(): ?ConsoleImport
    {
        $json = $this->records->read('console-achievements');

        return $json === null ? null : $this->console->map($json);
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function import(string $json, string $key, ?int $modified = null): void
    {
        if ($key === 'console-achievements') {
            $value = $this->console->map($json);
        } elseif (str_starts_with($key, 'achievements-')) {
            $value = $this->serializer->deserialize($json, CachedAchievements::class, 'json');
        } elseif ($key === 'steam-game-names') {
            $value = $this->serializer->deserialize($json, GameNames::class, 'json');
            $this->games->syncNames($value->names);
        } elseif ($key === 'battle-snapshot') {
            $snapshot = $this->serializer->deserialize($json, Snapshot::class, 'json');
            if (count($snapshot->players) !== 2) {
                throw new \RuntimeException('Expected exactly two players.');
            }
            $source = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
            if (is_object($source) && property_exists($source, 'excluded_games')) {
                $this->games->replaceExclusions($snapshot->excluded_games);
            }
        } elseif (!json_validate($json)) {
            throw new \RuntimeException('Invalid JSON for ' . $key);
        }
        if (isset($value) && !$value instanceof GameNames) {
            $notify = $modified === null && $this->records->modifiedAt($key) !== null;
            $this->ledger->record($key, $notify, $value);
        }
        $this->records->write($key, $json, $modified);
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     */
    public function write(
        string $key,
        StoredRecord $value,
        ?int $modified = null,
    ): void {
        $json = json_encode($value, JSON_THROW_ON_ERROR);
        if ($value instanceof CachedAchievements) {
            $notify = $modified === null && $this->records->modifiedAt($key) !== null;
            $this->ledger->record($key, $notify, $value);
        } elseif ($value instanceof GameNames) {
            $this->games->syncNames($value->names);
        }
        $this->records->write($key, $json, $modified);
    }

    /**
     * @return array<string,float>
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function globalPercentages(int $appId, ?int $maxAgeSeconds = null): array
    {
        $response = $this->read('global-percentages-' . $appId, PercentageResponse::class, $maxAgeSeconds);
        $percentages = [];
        foreach ($response?->achievementpercentages->achievements ?? [] as $item) {
            if (is_numeric($item->percent) && $item->percent >= 0 && $item->percent <= 100) {
                $percentages[$item->name] = (float) $item->percent;
            }
        }

        return $percentages;
    }
}
