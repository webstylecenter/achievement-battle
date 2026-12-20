<?php

declare(strict_types=1);

namespace AchievementBattle\Tests;

use AchievementBattle\Admin\Dto\Preferences;
use AchievementBattle\Admin\Dto\Showdown;
use AchievementBattle\Admin\Enum\Period;
use AchievementBattle\Admin\Enum\Setting;
use AchievementBattle\Admin\Enum\ShowdownMode;
use AchievementBattle\Battle\Dto\Player;
use AchievementBattle\Battle\Dto\Snapshot;
use AchievementBattle\Battle\Dto\SteamSync;
use AchievementBattle\Console\Mapper\ConsoleMapper;
use AchievementBattle\Notification\Dto\Request\KeysRequest;
use AchievementBattle\Notification\Dto\Request\SubscriptionRequest;
use AchievementBattle\Service\AchievementPoints;
use AchievementBattle\Service\AppConfig;
use AchievementBattle\Service\BattleApplicationService;
use AchievementBattle\Service\BattleCache;
use AchievementBattle\Service\BattleService;
use AchievementBattle\Service\BattleView;
use AchievementBattle\Service\GameBattleService;
use AchievementBattle\Service\HistoricalAchievementService;
use AchievementBattle\Service\IncrementalBattleService;
use AchievementBattle\Service\PeriodBattleService;
use AchievementBattle\Service\PlaytimeHistory;
use AchievementBattle\Service\Publisher;
use AchievementBattle\Service\RecordStore;
use AchievementBattle\Service\Settings;
use AchievementBattle\Service\SnapshotStore;
use AchievementBattle\Service\SteamApiClient;
use AchievementBattle\Service\SteamCatalogue;
use AchievementBattle\Service\UnlockLedger;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

require_once dirname(__DIR__) . '/TestDatabase.php';

final class BattleTest extends TestCase
{
    private TestDatabase $db;
    private RecordStore $store;

    protected function setUp(): void
    {
        $this->db = new TestDatabase();
        $this->store = $this->db->store;
    }

    public function testDashboardCacheReusesAndReplacesTheCompleteResponse(): void
    {
        $json = file_get_contents(dirname(__DIR__) . '/fixtures/cache/battle-snapshot.json');
        $this->store->import($json, 'battle-snapshot', 200);
        $builds = 0;
        $cache = new BattleCache(
            new \Symfony\Component\Lock\LockFactory(new \Symfony\Component\Lock\Store\InMemoryStore()),
            new \Symfony\Component\Cache\Adapter\ArrayAdapter(),
            $this->db->container->get('serializer'),
            function () use (&$builds): BattleView {
                ++$builds;
                return $this->db->container->get(BattleView::class);
            },
        );
        $first = $cache->get();
        self::assertSame($first->json, $cache->get()->json);
        self::assertSame(1, $builds);
        $this->store->import(str_replace('Test game', 'Updated title', $json), 'battle-snapshot', 201);
        $cache->markSync(true);
        self::assertTrue($cache->syncing());
        self::assertSame($first->etag, $cache->get()->etag);
        $fresh = $cache->get(refresh: true);
        $cache->markSync(false);
        self::assertFalse($cache->syncing());
        self::assertNotSame($first->etag, $fresh->etag);
        self::assertStringContainsString('Updated title', $cache->get()->json);
        self::assertSame(2, $builds);
        $cache->invalidate();
        $cache->get();
        self::assertSame(3, $builds);
    }

    public function testPushTestRejectsDifferentBrowserKeys(): void
    {
        $endpoint = 'https://fcm.googleapis.com/fcm/send/browser';
        $this->db->subscriptions->subscribe(hash('sha256', $endpoint), json_encode([
            'endpoint' => $endpoint,
            'keys' => ['auth' => str_repeat('b', 22), 'p256dh' => str_repeat('x', 87)],
        ], JSON_THROW_ON_ERROR));
        $publisher = $this->db->container->get(Publisher::class);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        $publisher->test(new SubscriptionRequest($endpoint, new KeysRequest(str_repeat('a', 22), str_repeat('x', 87))));
    }

    public function testDuplicateUnlocksAndIgnoredGames(): void
    {
        $key = 'achievements-left-10';
        $achievement = ['name' => 'A', 'api_name' => 'first', 'achieved' => true, 'unlock_time' => 100];
        $this->store->import(json_encode(['names' => [10 => 'Test']], JSON_THROW_ON_ERROR), 'steam-game-names');
        $this->store->import(json_encode(['data' => ['achievements' => [$achievement]]], JSON_THROW_ON_ERROR), $key, 200);
        self::assertSame(200, $this->store->records->modifiedAt($key));
        self::assertNull($this->store->records->read($key, 3600));
        $this->store->import(json_encode(['data' => ['achievements' => [
            $achievement, ['name' => 'Translation'] + $achievement, ['achieved' => false] + $achievement,
        ]]], JSON_THROW_ON_ERROR), $key);
        self::assertSame([100], iterator_to_array($this->db->unlocks->unlockTimes('left')));
        self::assertSame([], iterator_to_array($this->db->unlocks->unlockTimes('right')));
        $this->db->games->find(10)->ignored = true;
        $this->db->games->save();
        self::assertSame([], iterator_to_array($this->db->unlocks->unlockTimes('left')));
    }

    public function testMercureOnlyReceivesNewUnlocks(): void
    {
        $response = new MockResponse('ok');
        $client = new MockHttpClient($response);
        $publisher = new Publisher(
            http: $client,
            privateKey: '',
            publicKey: '',
            subject: '',
            subscriptions: $this->db->subscriptions,
            token: 'test.token.signature',
            url: 'https://hub.example.org',
        );
        $cache = new RecordStore(
            new ConsoleMapper($this->db->container->get('serializer')),
            $this->db->games,
            new UnlockLedger(new AppConfig(dirname(__DIR__, 2)), $this->db->games, $publisher, $this->db->unlocks),
            $this->store->records,
            $this->db->container->get('serializer'),
        );
        $cache->import(json_encode(['names' => [10 => 'Test game']], JSON_THROW_ON_ERROR), 'steam-game-names');
        $old = ['api_name' => 'a', 'name' => 'First', 'achieved' => true, 'unlock_time' => 100];
        $new = ['api_name' => 'b', 'name' => 'Second'] + $old;
        $key = 'achievements-left-10';
        $cache->import(json_encode(['data' => ['achievements' => [$old]]], JSON_THROW_ON_ERROR), $key, 200);
        self::assertSame(0, $client->getRequestsCount());
        $cache->import(json_encode(['data' => ['achievements' => [$old, $new]]], JSON_THROW_ON_ERROR), $key);
        $cache->import(json_encode(['data' => ['achievements' => [$old, $new]]], JSON_THROW_ON_ERROR), $key);
        self::assertSame(0, $client->getRequestsCount());
        $publisher->flush();
        $publisher->flush();
        self::assertSame(1, $client->getRequestsCount());
        parse_str($response->getRequestOptions()['body'], $body);
        self::assertSame('urn:battle:achievements', $body['topic']);
        self::assertEquals(
            ['player' => 'Left', 'achievement' => 'Second', 'game' => 'Test game'],
            json_decode($body['data'], true, 512, JSON_THROW_ON_ERROR),
        );
    }

    public function testSettingsProtectSteamKey(): void
    {
        $settings = new Settings($this->store->records, 'testing');
        $key = bin2hex(random_bytes(16));
        $preferences = new Preferences();
        $preferences->apiKey = $key;
        $settings->save($preferences);
        self::assertStringNotContainsString($key, $this->store->records->read('preferences'));
        self::assertSame($key, $settings->load()->apiKey);
    }

    public function testPushRequiresTrustedOrigin(): void
    {
        $this->expectException(BadRequestHttpException::class);
        new SubscriptionRequest(
            'https://fcm.googleapis.com.example.org/test',
            new KeysRequest(str_repeat('a', 22), str_repeat('a', 87)),
        );
    }

    public function testEverySettingAcceptsItsDefaultAndBounds(): void
    {
        foreach (Setting::cases() as $setting) {
            $limits = $setting->limits();
            foreach ([$limits->min, $limits->default, $limits->max] as $value) {
                self::assertEquals($value, $setting->parse((string) $value));
            }
        }
    }

    public function testConcurrencyCannotBeFractional(): void
    {
        $this->expectException(BadRequestHttpException::class);
        Setting::SteamConcurrency->parse('2.5');
    }

    public function testCooldownKeepsTheOriginalProgress(): void
    {
        $sync = new SteamSync(initial_complete: false, pending_games: 3);
        $limited = $sync->withCooldown(120);
        self::assertFalse($sync->rate_limited);
        self::assertTrue($limited->rate_limited);
        self::assertSame(120, $limited->rate_limited_until);
        self::assertFalse($limited->initial_complete);
        self::assertSame(3, $limited->pending_games);
    }

    public function testSteamRefreshReusesTypedRecords(): void
    {
        $requests = 0;
        $client = new MockHttpClient(static function (string $method, string $url) use (&$requests): MockResponse {
            if (str_contains($url, 'GetPlayerAchievements')) {
                ++$requests;
                return new MockResponse('{"playerstats":{"success":true,"achievements":[
                    {"achieved":1,"apiname":"first","unlocktime":1750000000}
                ]}}');
            }

            return new MockResponse(match (true) {
                str_contains($url, 'ResolveVanityURL') => '{"response":{"success":1,"steamid":"123"}}',
                str_contains($url, 'GetPlayerSummaries') => '{"response":{"players":[{"personaname":"Guest"}]}}',
                str_contains($url, 'GetRecentlyPlayedGames') => '{"response":{"games":[
                    {"appid":2677660,"name":"Indiana Jones","playtime_forever":7},
                    {"appid":42,"playtime_forever":180}
                ]}}',
                str_contains($url, 'GetOwnedGames') => '{"response":{"games":[
                    {"appid":42,"name":"Test","playtime_forever":180}
                ]}}',
                str_contains($url, 'GetGlobalAchievementPercentages') => '{"achievementpercentages":{
                    "achievements":[{"name":"first","percent":8.5}]
                }}',
            });
        });
        $settings = new Settings($this->store->records, 'testing');
        $settings->save(new Preferences(apiKey: str_repeat('a', 32)));
        $config = new AppConfig(dirname(__DIR__, 2), preferences: $settings);
        $steam = new SteamApiClient($config, $client, $this->db->container->get('serializer'));
        $summary = $steam->playerSummary('123');
        self::assertSame('Guest', $summary->personaname);
        self::assertNull($summary->avatarfull);
        $snapshots = new SnapshotStore($this->store);
        $application = new BattleApplicationService(
            battle: new IncrementalBattleService(
                battle: new BattleService($this->store, $config, $steam),
                cache: $this->store,
                config: $config,
                steam: $steam,
                store: $snapshots,
            ),
            historical: new HistoricalAchievementService($this->store, $config),
            playtime: new PlaytimeHistory($this->store),
            store: $snapshots,
        );
        self::assertSame(4, $application->refresh()->sync->processed_this_run);
        self::assertSame(0, $application->refresh()->sync->processed_this_run);
        self::assertSame(4, $requests);
        self::assertSame(8.5, $this->store->globalPercentages(42)['first']);
        foreach ($application->cachedSnapshot()->players as $player) {
            self::assertSame(2, $player->achievement_count);
            self::assertSame(2677660, $player->recent_games[0]->app_id);
            self::assertSame(0, $player->sync->pending_games);
            self::assertSame('first', $player->recent_achievements[0]->name);
        }
    }

    public function testPeriodScoresRebuildLegacyDatesForArbitraryPlayerKeys(): void
    {
        $this->store->records->write('monthly-battle-summary', '{"counts":{},"signature":"old","history":[
            {"starts_at":"2025-01-01","ends_at":"2025-02-01","players":{}}
        ]}');
        $start = new \DateTimeImmutable('first day of this month 00:00', new \DateTimeZone('Europe/Amsterdam'));
        $previous = $start->modify('-1 month')->getTimestamp();
        $this->store->import(json_encode(['data' => ['achievements' => [
            ['achieved' => true, 'name' => 'Before', 'unlock_time' => $start->getTimestamp() - 1],
            ['achieved' => true, 'name' => 'During', 'unlock_time' => $start->getTimestamp()],
        ]]], JSON_THROW_ON_ERROR), 'achievements-guest_one-10', 100);
        $service = $this->db->container->get(PeriodBattleService::class);
        $snapshot = new Snapshot(players: [
            new Player(key: 'guest_one'),
            new Player(account_created: $previous, key: 'guest_two'),
        ]);
        $service->enrich($snapshot);
        self::assertSame($start->modify('first day of january')->getTimestamp(), $snapshot->period_competition->starts_at);
        self::assertSame($start->format('n') === '1' ? 1 : 2, $snapshot->players[0]->period_achievement_count);
        self::assertSame(1, $snapshot->period_history[0]->players['guest_one']);
        $service->enrich($snapshot);
        self::assertSame($previous, $snapshot->period_history[1]->starts_at);
        self::assertSame($start->getTimestamp(), $snapshot->period_history[1]->ends_at);
        self::assertSame(['guest_one' => 1, 'guest_two' => 0], $snapshot->period_history[1]->players);
    }

    public function testPeriodHistoryIncludesEveryCompletedMonthThisYearWithoutAnAccountDate(): void
    {
        $service = $this->db->container->get(PeriodBattleService::class);
        $snapshot = new Snapshot(players: [new Player(key: 'guest_one'), new Player(key: 'guest_two')]);
        $service->enrich($snapshot);

        $current = new \DateTimeImmutable('first day of this month 00:00', new \DateTimeZone('Europe/Amsterdam'));
        self::assertCount((int) $current->format('n'), $snapshot->period_history);
        foreach ($snapshot->period_history as $row) {
            self::assertSame($current->getTimestamp(), $row->starts_at);
            $current = $current->modify('-1 month');
        }
    }

    public function testAmsterdamBoundariesAcrossNewYearAndSummerTime(): void
    {
        $zone = new \DateTimeZone('Europe/Amsterdam');
        $day = new \DateTimeImmutable('2027-01-01 00:01', $zone);
        self::assertSame('2026-12-28 00:00', Period::Week->start($day)->format('Y-m-d H:i'));
        self::assertSame('2027-01-01 00:00', Period::Year->start($day)->format('Y-m-d H:i'));
        $sunday = new \DateTimeImmutable('2026-03-29 23:59:59', $zone);
        $monday = Period::Week->next(Period::Week->start($sunday));
        self::assertSame($sunday->getTimestamp() + 1, $monday->getTimestamp());
        self::assertSame('2026-04-01 00:00', Period::Month->next(Period::Month->start($sunday))->format('Y-m-d H:i'));
    }

    public function testStoreGameWithoutLocalRecordsAndSubsequentSync(): void
    {
        $store = new SteamCatalogue(new MockHttpClient([
            new MockResponse('{"items":[{"type":"app","id":620,"name":"Portal 2"},{"type":"sub","id":12}]}'),
            new MockResponse('{"620":{"data":{"type":"game","name":"Portal 2","achievements":{"total":51}}}}'),
            new MockResponse('{"42":{"data":{"type":"game","name":"No achievements"}}}'),
        ]));
        $service = new GameBattleService(
            $this->store,
            $store,
            $this->db->container->get(AppConfig::class),
            $this->db->games,
            new SnapshotStore($this->store),
        );
        $choices = $store->search('portal');
        self::assertCount(1, $choices);
        $game = $service->select($choices[0]->id);
        $settings = $this->db->container->get(Settings::class);
        $preferences = new Preferences();
        $preferences->setShowdown(new Showdown(game: $game, mode: ShowdownMode::Game));
        $settings->save($preferences);
        self::assertEquals($game, $settings->load()->showdown()->game);
        $snapshot = new Snapshot([new Player('a'), new Player('b')]);
        $battle = $service->progress($game, $snapshot);
        self::assertSame(51, $battle->total);
        self::assertSame(['a' => 0, 'b' => 0], $battle->players);
        $this->store->import('{"data":{"total":52,"unlocked":8}}', 'achievements-b-620', 100);
        $battle = $service->progress($game, $snapshot);
        self::assertSame(52, $battle->total);
        self::assertSame(['a' => 0, 'b' => 8], $battle->players);
        $this->expectException(BadRequestHttpException::class);
        $service->select(42);
    }

    public function testRarityAndCompletion(): void
    {
        $points = new AchievementPoints(
            basePoints: 10,
            completionBonus: 25,
            rarePercent: 10,
            rarityFloor: 0.1,
            rarityWeight: 1,
            sizeExponent: 1.5,
            sizeThreshold: 30,
        );
        self::assertSame(10.0, $points->forUnlock(null, 30));
        self::assertSame(25.0, $points->forGame(true, $points->forUnlock(10, 30)));
        self::assertLessThan(10, $points->forUnlock(null, 100));
    }
}
