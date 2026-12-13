<?php

declare(strict_types=1);

namespace AchievementBattle\Command;

use AchievementBattle\BattleApplicationService;
use AchievementBattle\CacheRepository;
use AchievementBattle\JsonRecord;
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
        private CacheRepository $cache,
        private LockFactory $locks,
        private string $rootDirectory,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument] string $platform = 'steam',
        #[Option('Use the locally generated console-achievements.json')] bool $offline = false,
    ): int {
        $lock = $this->locks->createLock('battle-sync');
        if (!$lock->acquire()) {
            throw new RuntimeException('Another sync or import is running.');
        }

        if ($platform === 'steam' && !$offline) {
            $snapshot = $this->battle->refresh();
            $io->writeln(json_encode($snapshot['sync'] ?? [], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));

            return 0;
        }
        if ($platform !== 'playstation') {
            throw new RuntimeException('Use steam or playstation [--offline].');
        }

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
        $data = is_string($json) ? JsonRecord::from(json_decode($json, true, 512, JSON_THROW_ON_ERROR)) : null;
        if (!$data) {
            throw new RuntimeException('Empty console import.');
        }
        $this->cache->write('console-achievements', $data);
        $io->success('PlayStation import complete.');

        return 0;
    }
}
