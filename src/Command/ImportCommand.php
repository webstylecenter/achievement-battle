<?php

declare(strict_types=1);

namespace AchievementBattle\Command;

use AchievementBattle\CacheRepository;
use AchievementBattle\JsonRecord;
use Doctrine\DBAL\Connection;
use RuntimeException;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Lock\LockFactory;

#[AsCommand('battle:import', 'Import a legacy var directory without Steam calls or notifications')]
final readonly class ImportCommand
{
    public function __construct(private CacheRepository $cache, private Connection $db, private LockFactory $locks)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Argument] string $directory): int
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
                    || $this->cache->modifiedAt($key) !== null
                ) {
                    continue;
                }

                $contents = file_get_contents($file);
                $time = filemtime($file);
                if ($contents === false || $time === false) {
                    throw new RuntimeException('Cannot read ' . $file);
                }
                $data = JsonRecord::from(json_decode($contents, true, 512, JSON_THROW_ON_ERROR));
                if (!$data || ($key === 'battle-snapshot' && !is_array($data['players'] ?? null))) {
                    throw new RuntimeException('Invalid legacy data in ' . $file);
                }
                $this->cache->write($key, $data, $time);
                ++$count;
            }

            return $count;
        });

        $io->success(sprintf('Imported %d new records. Existing records were retained.', $count));

        return 0;
    }
}
