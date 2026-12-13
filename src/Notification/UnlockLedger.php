<?php

declare(strict_types=1);

namespace AchievementBattle\Notification;

use AchievementBattle\Notification\Dto\Unlock;
use Doctrine\DBAL\Connection;

final readonly class UnlockLedger
{
    public function __construct(private Connection $db, private Publisher $publisher)
    {
    }

    /** @param array<string,mixed> $record */
    public function record(string $key, array $record, bool $notify): void
    {
        if (preg_match('/^achievements-(.+)-(\d+)$/D', $key, $matches)) {
            $data = $record['data'] ?? null;
            if (is_array($data)) {
                $this->game($matches[1], 'steam', ['id' => $matches[2]] + $data, $notify);
            }
        } elseif ($key === 'console-achievements') {
            foreach ($record as $player => $data) {
                if (!is_array($data) || !is_array($data['playstation'] ?? null)) {
                    continue;
                }
                foreach ($data['playstation'] as $game) {
                    if (is_array($game)) {
                        $this->game($player, 'playstation', $game, $notify);
                    }
                }
            }
        }
    }

    /** @param array<array-key,mixed> $game */
    private function game(string $player, string $platform, array $game, bool $notify): void
    {
        $id = $game['id'] ?? null;
        if (!is_string($id) || !is_array($game['achievements'] ?? null)) {
            return;
        }

        $known = array_flip(array_filter($this->db->fetchFirstColumn(
            'SELECT fingerprint FROM battle_unlock WHERE player = ? AND platform = ? AND game_id = ?',
            [$player, $platform, $id],
        ), 'is_string'));
        foreach ($game['achievements'] as $item) {
            if (!is_array($item) || ($platform === 'steam' && ($item['achieved'] ?? null) !== true)) {
                continue;
            }

            $name = $item['name'] ?? null;
            $code = $item['api_name'] ?? $item['id'] ?? $name;
            $earned = $item['unlock_time'] ?? null;
            if ($platform === 'playstation' && is_string($item['unlocked_at'] ?? null)) {
                $earned = strtotime($item['unlocked_at']);
            }
            if (!is_string($name) || !is_string($code) || !is_int($earned) || $earned <= 0) {
                continue;
            }

            $hash = hash('sha256', serialize([$player, $platform, $id, $code ?: $name]));
            if (isset($known[$hash])) {
                continue;
            }
            $known[$hash] = true;
            $this->db->insert('battle_unlock', [
                'fingerprint' => $hash,
                'player' => $player,
                'platform' => $platform,
                'game_id' => $id,
                'achievement' => $name,
                'earned' => $earned,
            ]);

            if ($notify) {
                $title = $game['name'] ?? $this->db->fetchOne('SELECT name FROM game WHERE id = ?', [$id]);
                $this->publisher->publish(new Unlock(ucfirst($player), $name, is_string($title) ? $title : $id));
            }
        }
    }
}
