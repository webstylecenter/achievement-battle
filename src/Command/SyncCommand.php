<?php

declare(strict_types=1);

namespace AchievementBattle\Command;

use AchievementBattle\Service\BattleApplicationService;
use AchievementBattle\Service\BattleCache;
use AchievementBattle\Service\Publisher;
use AchievementBattle\Service\RecordStore;
use RuntimeException;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Process\Process;

#[AsCommand('battle:sync', 'Refresh Steam or PlayStation data')]
final readonly class SyncCommand
{
    public function __construct(
        private BattleApplicationService $battle,
        private RecordStore $cache,
        private BattleCache $dashboard,
        private LockFactory $locks,
        private Publisher $publisher,
        private string $rootDirectory,
    ) {
    }

    /**
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     * @throws \Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Lock\Exception\LockAcquiringException
     * @throws \Symfony\Component\Lock\Exception\LockConflictedException
     * @throws \Symfony\Component\Process\Exception\InvalidArgumentException
     * @throws \Symfony\Component\Process\Exception\LogicException
     * @throws \Symfony\Component\Process\Exception\RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option('Use the locally generated console-achievements.json')] bool $offline = false,
        #[Argument] string $platform = 'steam',
    ): int {
        $lock = $this->locks->createLock('battle-sync');
        if (!$lock->acquire()) {
            throw new RuntimeException('Another sync or import is running.');
        }

        $steam = $platform === 'steam' && !$offline;
        if (!$steam && $platform !== 'playstation') {
            throw new RuntimeException('Use steam or playstation [--offline].');
        }

        $this->dashboard->markSync(true);
        try {
            if ($steam) {
                $snapshot = $this->battle->refresh();
            } else {
                $this->importPlayStation($offline);
                if ($this->cache->records->modifiedAt('battle-snapshot') === null) {
                    $io->success('PlayStation import complete.');
                    return 0;
                }
            }
            $this->dashboard->get(refresh: true);
        } finally {
            $this->dashboard->markSync(false);
        }

        $this->publisher->flush();
        if (isset($snapshot)) {
            $io->writeln(json_encode($snapshot->sync ?? [], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
        } else {
            $io->success('PlayStation import complete.');
        }

        return 0;
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Process\Exception\InvalidArgumentException
     * @throws \Symfony\Component\Process\Exception\LogicException
     * @throws \Symfony\Component\Process\Exception\RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    private function importPlayStation(bool $offline): void
    {
        if (!$offline) {
            $process = new Process(
                ['node', '--env-file=.env.console', 'tools/console-importer/sync.mjs'],
                $this->rootDirectory,
            );
            $process->setTimeout(3600);
            $process->mustRun();
        }

        $file = $this->rootDirectory . '/var/import/console-achievements.json';
        $json = file_get_contents($file);
        if (!is_string($json)) {
            throw new RuntimeException('Cannot read console import.');
        }
        $this->cache->import($json, 'console-achievements');
    }
}
