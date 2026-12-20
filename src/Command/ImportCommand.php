<?php

declare(strict_types=1);

namespace AchievementBattle\Command;

use AchievementBattle\Service\BattleCache;
use AchievementBattle\Service\RecordStore;
use Doctrine\DBAL\Connection;
use RuntimeException;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Lock\LockFactory;

#[AsCommand('battle:import', 'Import a legacy var directory without Steam calls or notifications')]
final readonly class ImportCommand
{
    public function __construct(
        private RecordStore $cache,
        private Connection $db,
        private BattleCache $dashboard,
        private LockFactory $locks,
    ) {
    }

    /**
     * @throws \Psr\Cache\InvalidArgumentException
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Lock\Exception\LockAcquiringException
     * @throws \Symfony\Component\Lock\Exception\LockConflictedException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function __invoke(#[Argument] string $directory, SymfonyStyle $io): int
    {
        $lock = $this->locks->createLock('battle-sync');
        if (!$lock->acquire()) {
            throw new RuntimeException('Sync already running.');
        }
        $files = glob($directory . '/cache/*.json') ?: [];
        $console = $directory . '/import/console-achievements.json';
        if (is_file($console)) {
            $files[] = $console;
        }
        if (!$files) {
            throw new RuntimeException('No legacy files found. Pass the old var directory.');
        }

        $count = $this->db->transactional(function () use ($files): int {
            $count = 0;
            foreach ($files as $file) {
                $key = basename($file, '.json');
                if (
                    !preg_match('/^(battle-snapshot|steam-game-names|steam-rate-limit|console-achievements|'
                        . 'global-percentages-\d+|(?:achievements|achievement-failure)-[\w.-]+-\d+|'
                        . 'playtime-history-[\w.-]+)$/D', $key)
                    || $this->cache->records->modifiedAt($key) !== null
                ) {
                    continue;
                }

                $contents = file_get_contents($file);
                $time = filemtime($file);
                if ($contents === false || $time === false) {
                    throw new RuntimeException('Cannot read ' . $file);
                }
                $this->cache->import($contents, $key, $time);
                ++$count;
            }

            return $count;
        });

        if ($count > 0) {
            $this->dashboard->invalidate();
        }
        $io->success(sprintf('Imported %d new records. Existing records were retained.', $count));

        return 0;
    }
}
