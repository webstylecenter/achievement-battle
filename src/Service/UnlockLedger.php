<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Console\Dto\ConsoleImport;
use AchievementBattle\Entity\BattleUnlock;
use AchievementBattle\Notification\Dto\Unlock;
use AchievementBattle\Repositories\BattleUnlockRepository;
use AchievementBattle\Repositories\GameRepository;
use AchievementBattle\Steam\Dto\CachedAchievements;

final readonly class UnlockLedger
{
    public function __construct(
        private AppConfig $config,
        private GameRepository $games,
        private Publisher $publisher,
        private BattleUnlockRepository $unlocks,
    ) {
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     */
    public function record(string $key, bool $notify, CachedAchievements|ConsoleImport $record): void
    {
        if ($record instanceof CachedAchievements) {
            if (!preg_match('/^achievements-(.+)-(\d+)$/D', $key, $matches)) {
                return;
            }
            [, $player, $id] = $matches;
            $known = $this->unlocks->fingerprints($id, 'steam', $player);
            foreach ($record->data->achievements as $item) {
                if ($item->achieved && $item->name !== null && $item->unlock_time !== null) {
                    $this->add(
                        $item->api_name,
                        $item->unlock_time,
                        $id,
                        $known,
                        $item->name,
                        $notify,
                        'steam',
                        $player,
                    );
                }
            }
        } else {
            foreach ($record->accounts as $player => $account) {
                foreach ($account->playstation ?? [] as $game) {
                    $known = $this->unlocks->fingerprints($game->id, 'playstation', $player);
                    foreach ($game->achievements as $item) {
                        $time = $item->unlocked_at;
                        $earned = is_string($time) ? strtotime($time) : $time;
                        if ($item->name !== null && is_int($earned)) {
                            $this->add(
                                $item->id,
                                $earned,
                                $game->id,
                                $known,
                                $item->name,
                                $notify,
                                'playstation',
                                $player,
                                $game->name,
                            );
                        }
                    }
                    $this->unlocks->save();
                }
            }
        }
        $this->unlocks->save();
    }

    /**
     * @param array<string,true> $known
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     */
    private function add(
        ?string $code,
        int $earned,
        string $id,
        array &$known,
        string $name,
        bool $notify,
        string $platform,
        string $player,
        ?string $title = null,
    ): void {
        $hash = hash('sha256', serialize([$player, $platform, $id, $code ?: $name]));
        if ($earned <= 0 || isset($known[$hash])) {
            return;
        }
        $known[$hash] = true;
        $this->unlocks->add(new BattleUnlock($name, $earned, $hash, $id, $platform, $player));
        if ($notify) {
            $title ??= $platform === 'steam' ? $this->games->byId((int) $id)?->name : null;
            $names = array_column($this->config->players(), 'shortName', 'key');
            $this->publisher->publish(new Unlock($name, $title ?? $id, $names[$player] ?? ucfirst($player)));
        }
    }
}
