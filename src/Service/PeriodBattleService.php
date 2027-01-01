<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Admin\Enum\Period;
use AchievementBattle\Admin\Enum\ShowdownMode;
use AchievementBattle\Battle\Dto\PeriodWindow;
use AchievementBattle\Battle\Dto\PeriodScore;
use AchievementBattle\Battle\Dto\PeriodCounts;
use AchievementBattle\Battle\Dto\PeriodScores;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Repositories\BattleUnlockRepository;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

final class PeriodBattleService
{
    private const TIMEZONE = 'Europe/Amsterdam';
    private const CACHE_KEY = 'period-battle-summary-v1';

    private readonly DateTimeZone $timezone;

    public function __construct(
        private readonly RecordStore $cache,
        private readonly AppConfig $config,
        private readonly BattleUnlockRepository $unlocks,
    ) {
        $this->timezone = new DateTimeZone(self::TIMEZONE);
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function enrich(Snapshot $snapshot): Snapshot
    {
        $settings = $this->config->showdown();
        $now = new DateTimeImmutable('now', $this->timezone);
        $unit = $settings->mode === ShowdownMode::YearAndGame ? Period::Year : $settings->period;
        $start = $unit->start($now);
        $period = new PeriodWindow(
            ends_at: $unit->next($start)->getTimestamp(),
            starts_at: $start->getTimestamp(),
            history: $settings->history,
            period: $unit,
        );
        $scores = $this->periodScores($settings->history->start($now), $period, $snapshot);
        $players = $snapshot->players;

        foreach ($players as $player) {
            $key = $player->key;
            if ($key !== '') {
                $player->period_achievement_count = $scores->counts[$key] ?? 0;
            }
        }

        $snapshot->period_competition = $period;
        $snapshot->period_history = $scores->history;

        return $snapshot;
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    private function periodScores(DateTimeImmutable $current, PeriodWindow $period, Snapshot $snapshot): PeriodScores
    {
        $players = $snapshot->players;
        $second = $players[1] ?? throw new RuntimeException('Second player is missing.');
        $createdAt = $second->account_created;
        $signature = hash('sha256', serialize([
            $createdAt, $current->getTimestamp(), $period, array_column($players, 'key'),
            $this->config->excludedAppIds(), $this->cache->records->signature(),
        ]));
        $cached = $this->cache->read(self::CACHE_KEY, PeriodScores::class);
        if ($cached?->signature === $signature) {
            return $cached;
        }

        $counts = [];
        $buckets = [];
        $firstSecondPlayerUnlock = null;

        foreach ($players as $player) {
            $playerKey = $player->key;

            if ($playerKey === '') {
                continue;
            }

            $stats = $this->countAchievements($period, $playerKey);

            $counts[$playerKey] = $stats->count;
            $buckets[$playerKey] = $stats->buckets;

            if ($playerKey === $second->key) {
                $firstSecondPlayerUnlock = $stats->earliestUnlock;
            }
        }

        $history = $this->historyRows(
            $buckets,
            $current,
            $period->history,
            $createdAt ?? $firstSecondPlayerUnlock,
        );

        $scores = new PeriodScores($counts, $history, $signature);
        try {
            $this->cache->write(self::CACHE_KEY, $scores);
        } catch (\Doctrine\DBAL\Exception | \JsonException $exception) {
            // A read-only web server can still return up-to-date period scores.
            error_log('Could not cache period battle scores: ' . $exception->getMessage());
        }

        return $scores;
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     */
    private function countAchievements(PeriodWindow $period, string $playerKey): PeriodCounts
    {
        $counts = new PeriodCounts();
        foreach ($this->unlocks->unlockTimes($playerKey) as $unlockTime) {
            if ($counts->earliestUnlock === null || $unlockTime < $counts->earliestUnlock) {
                $counts->earliestUnlock = $unlockTime;
            }

            if ($unlockTime >= $period->starts_at && $unlockTime < $period->ends_at) {
                $counts->count++;
            }

            $date = (new DateTimeImmutable('@' . $unlockTime))->setTimezone($this->timezone);
            $bucket = $period->history->start($date)->getTimestamp();
            $counts->buckets[$bucket] = ($counts->buckets[$bucket] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * @param array<string, array<int, int>> $buckets
     * @return list<PeriodScore>
     * @throws \DateMalformedStringException
     */
    private function historyRows(array $buckets, DateTimeImmutable $current, Period $history, ?int $origin): array
    {
        $first = $history->start(Period::Year->start($current));
        if ($origin !== null && $origin > 0 && $origin < $first->getTimestamp()) {
            $first = $history->start($current->setTimestamp($origin));
        }

        $rows = [];
        for ($cursor = $current; $cursor >= $first; $cursor = $cursor->modify('-1 ' . $history->value)) {
            $scores = [];
            foreach ($buckets as $key => $counts) {
                $scores[$key] = $counts[$cursor->getTimestamp()] ?? 0;
            }

            $rows[] = new PeriodScore($history->next($cursor)->getTimestamp(), $scores, $cursor->getTimestamp());
        }

        return $rows;
    }
}
