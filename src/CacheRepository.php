<?php

declare(strict_types=1);

namespace AchievementBattle;

use AchievementBattle\Notification\UnlockLedger;
use Doctrine\DBAL\Connection;

final readonly class CacheRepository
{
    public function __construct(private Connection $db, private UnlockLedger $ledger)
    {
    }

    /** @return array<string, mixed>|null */
    public function read(string $key, ?int $maxAgeSeconds = null): ?array
    {
        $row = $this->db->fetchAssociative('SELECT * FROM battle_record WHERE record_id = ?', [$key]);
        if (!$row || !is_numeric($row['modified']) || !is_string($row['payload'])) {
            return null;
        }
        if ($maxAgeSeconds !== null && time() - (int) $row['modified'] > $maxAgeSeconds) {
            return null;
        }

        return JsonRecord::from(json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR));
    }

    /** @param array<string, mixed> $data */
    public function write(string $key, array $data, ?int $modified = null): void
    {
        $row = ['payload' => json_encode($data, JSON_THROW_ON_ERROR), 'modified' => $modified ?? time()];
        $id = ['record_id' => $key];
        $exists = $this->modifiedAt($key) !== null;
        $this->ledger->record($key, $data, $exists && $modified === null);
        if (!$exists) {
            $this->db->insert('battle_record', $id + $row);
        } else {
            $this->db->update('battle_record', $row, $id);
        }

        if ($key === 'steam-game-names' && is_array($data['names'] ?? null)) {
            $known = $this->db->fetchAllKeyValue('SELECT id, name FROM game');
            foreach ($data['names'] as $appId => $name) {
                if (!is_int($appId) || !is_string($name)) {
                    continue;
                }
                if (!isset($known[$appId])) {
                    $this->db->insert('game', ['id' => $appId, 'name' => $name]);
                } elseif ($known[$appId] !== $name) {
                    $this->db->update('game', ['name' => $name], ['id' => $appId]);
                }
            }
        }
    }

    /** @return list<int> */
    public function appIds(string $player): array
    {
        $prefix = 'achievements-' . $player . '-';
        $ids = [];
        $keys = $this->db->fetchFirstColumn(
            'SELECT record_id FROM battle_record WHERE record_id LIKE ?',
            [$prefix . '%'],
        );
        foreach ($keys as $key) {
            if (!is_string($key)) {
                continue;
            }
            $suffix = substr($key, strlen($prefix));
            if (ctype_digit($suffix)) {
                $ids[] = (int) $suffix;
            }
        }
        sort($ids, SORT_NUMERIC);

        return $ids;
    }

    /** @return iterable<int> */
    public function unlockTimes(string $player): iterable
    {
        $sql = "SELECT earned FROM battle_unlock u WHERE player = ? AND platform = 'steam' AND earned <= ?
            AND NOT EXISTS (SELECT 1 FROM game g WHERE g.id = u.game_id AND g.ignored = 1)";
        foreach ($this->db->iterateColumn($sql, [$player, time()]) as $earned) {
            if (is_numeric($earned)) {
                yield (int) $earned;
            }
        }
    }

    public function signature(): string
    {
        return hash('sha256', serialize($this->db->fetchAllKeyValue(
            "SELECT record_id, modified FROM battle_record WHERE record_id LIKE 'achievements-%' ORDER BY record_id"
        )));
    }

    /** @return array<string, float> */
    public function globalPercentages(int $appId, ?int $maxAgeSeconds = null): array
    {
        $data = $this->read(
            sprintf('global-percentages-%d', $appId),
            $maxAgeSeconds,
        );
        $container = is_array($data) ? ($data['achievementpercentages'] ?? null) : null;
        $items = is_array($container) ? ($container['achievements'] ?? null) : null;
        $result = [];

        if (!is_array($items)) {
            return $result;
        }

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $name = $item['name'] ?? null;
            $percent = $item['percent'] ?? null;

            if (is_string($name) && is_numeric($percent) && $percent >= 0 && $percent <= 100) {
                $result[$name] = (float) $percent;
            }
        }

        return $result;
    }

    public function modifiedAt(string $key): ?int
    {
        $time = $this->db->fetchOne('SELECT modified FROM battle_record WHERE record_id = ?', [$key]);

        return is_numeric($time) ? (int) $time : null;
    }

    public function delete(string $key): void
    {
        $this->db->delete('battle_record', ['record_id' => $key]);
    }
}
