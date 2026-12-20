<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Battle\Dto\Month;
use AchievementBattle\Battle\Dto\MonthScore;
use AchievementBattle\Battle\Dto\MonthlyCounts;
use AchievementBattle\Battle\Dto\MonthlyScores;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Repositories\BattleUnlockRepository;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

final class MonthlyBattleService
{
    private const TIMEZONE = 'Europe/Amsterdam';
    private const CACHE_KEY = 'monthly-battle-summary-v3';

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
        $month = $this->monthWindow();
        $scores = $this->monthlyScores($month, $snapshot);
        $players = $snapshot->players;

        foreach ($players as $player) {
            $key = $player->key;
            if ($key !== '') {
                $player->monthly_achievement_count = $scores->counts[$key] ?? 0;
            }
        }

        $snapshot->monthly_competition = $month;
        $snapshot->monthly_history = $scores->history;

        return $snapshot;
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     * @throws \JsonException
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    private function monthlyScores(Month $month, Snapshot $snapshot): MonthlyScores
    {
        $players = $snapshot->players;
        $second = $players[1] ?? throw new RuntimeException('Second player is missing.');
        $createdAt = $second->account_created;
        $signature = $this->sourceSignature($createdAt, $month->starts_at);
        $cached = $this->cache->read(self::CACHE_KEY, MonthlyScores::class);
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

            $stats = $this->countAchievements(
                $month->ends_at,
                $month->starts_at,
                $playerKey,
            );

            $counts[$playerKey] = $stats->monthly;
            $buckets[$playerKey] = $stats->buckets;

            if ($playerKey === $second->key) {
                $firstSecondPlayerUnlock = $stats->earliestUnlock;
            }
        }

        $history = $this->historyRows(
            $buckets,
            $month->starts_at,
            $createdAt ?? $firstSecondPlayerUnlock,
        );

        $scores = new MonthlyScores($counts, $history, $signature);
        try {
            $this->cache->write(self::CACHE_KEY, $scores);
        } catch (\Doctrine\DBAL\Exception | \JsonException $exception) {
            // A read-only web server can still return up-to-date monthly scores.
            error_log('Could not cache monthly battle scores: ' . $exception->getMessage());
        }

        return $scores;
    }

    private function monthWindow(): Month
    {
        $start = (new DateTimeImmutable('now', $this->timezone))
            ->modify('first day of this month')
            ->setTime(0, 0, 0);
        $end = $start->modify('+1 month');

        return new Month($end->getTimestamp(), $start->getTimestamp());
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    private function sourceSignature(?int $createdAt, int $monthStartTimestamp): string
    {
        return hash('sha256', serialize([
            $monthStartTimestamp, $createdAt, $this->config->excludedAppIds(),
            $this->cache->records->signature(),
        ]));
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \Doctrine\DBAL\Exception
     */
    private function countAchievements(int $monthEnd, int $monthStart, string $playerKey): MonthlyCounts
    {
        $counts = new MonthlyCounts();
        foreach ($this->unlocks->unlockTimes($playerKey) as $unlockTime) {
            if ($counts->earliestUnlock === null || $unlockTime < $counts->earliestUnlock) {
                $counts->earliestUnlock = $unlockTime;
            }

            if ($unlockTime >= $monthStart && $unlockTime < $monthEnd) {
                $counts->monthly++;
            }

            $date = (new DateTimeImmutable('@' . $unlockTime))->setTimezone($this->timezone);
            $bucket = $date->modify('first day of this month')->setTime(0, 0, 0)->getTimestamp();
            $counts->buckets[$bucket] = ($counts->buckets[$bucket] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * @param array<string, array<int, int>> $buckets
     * @return list<MonthScore>
     * @throws \DateMalformedStringException
     */
    private function historyRows(array $buckets, int $currentStart, ?int $origin): array
    {
        $current = (new DateTimeImmutable('@' . $currentStart))->setTimezone($this->timezone);
        $first = $current->setDate((int) $current->format('Y'), 1, 1);
        if ($origin !== null && $origin > 0 && $origin < $first->getTimestamp()) {
            $originDate = (new DateTimeImmutable('@' . $origin))->setTimezone($this->timezone);
            $first = $originDate->modify('first day of this month')->setTime(0, 0, 0);
        }

        $rows = [];

        for ($cursor = $current->modify('-1 month'); $cursor >= $first; $cursor = $cursor->modify('-1 month')) {
            $scores = [];

            foreach ($buckets as $key => $months) {
                $scores[$key] = $months[$cursor->getTimestamp()] ?? 0;
            }

            $rows[] = new MonthScore($cursor->modify('+1 month')->getTimestamp(), $scores, $cursor->getTimestamp());
        }

        return $rows;
    }
}
