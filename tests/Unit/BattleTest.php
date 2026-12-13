<?php

declare(strict_types=1);

namespace AchievementBattle\Tests;

use AchievementBattle\AchievementPoints;
use AchievementBattle\Admin\Dto\Preferences;
use AchievementBattle\Admin\Enum\Setting;
use AchievementBattle\Admin\Settings;
use AchievementBattle\Battle\Dto\SteamSync;
use AchievementBattle\CacheRepository;
use AchievementBattle\Notification\Dto\Request\KeysRequest;
use AchievementBattle\Notification\Dto\Request\SubscriptionRequest;
use AchievementBattle\Notification\Publisher;
use AchievementBattle\Notification\UnlockLedger;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class BattleTest extends TestCase
{
    private Connection $db;
    private CacheRepository $store;

    protected function setUp(): void
    {
        $this->db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->db->executeStatement('CREATE TABLE battle_record (record_id TEXT PRIMARY KEY, payload TEXT, modified INT)');
        $this->db->executeStatement('CREATE TABLE game (id INT PRIMARY KEY, name TEXT, ignored INT DEFAULT 0)');
        $this->db->executeStatement('CREATE TABLE battle_unlock (
            fingerprint TEXT PRIMARY KEY, player TEXT, platform TEXT, game_id TEXT, achievement TEXT, earned INT
        )');
        $publisher = new Publisher($this->db, '', '', '', '', '');
        $this->store = new CacheRepository($this->db, new UnlockLedger($this->db, $publisher));
    }

    public function testDuplicateUnlocksAndIgnoredGames(): void
    {
        $key = 'achievements-peter-10';
        $achievement = ['name' => 'A', 'api_name' => 'first', 'achieved' => true, 'unlock_time' => 100];
        $this->store->write('steam-game-names', ['names' => [10 => 'Test']]);
        $this->store->write($key, ['data' => ['achievements' => [$achievement]]], 200);
        self::assertSame(200, $this->store->modifiedAt($key));
        self::assertNull($this->store->read($key, 3600));
        $this->store->write($key, ['data' => ['achievements' => [
            $achievement, ['name' => 'Translation'] + $achievement, ['achieved' => false] + $achievement,
        ]]]);
        self::assertSame([100], iterator_to_array($this->store->unlockTimes('peter')));
        self::assertSame([], iterator_to_array($this->store->unlockTimes('florian')));
        $this->db->update('game', ['ignored' => 1], ['id' => 10]);
        self::assertSame([], iterator_to_array($this->store->unlockTimes('peter')));
    }

    public function testMercureOnlyReceivesNewUnlocks(): void
    {
        $response = new MockResponse('ok');
        $client = new MockHttpClient($response);
        $publisher = new Publisher($this->db, 'https://hub.example.org', 'test.token.signature', '', '', '', $client);
        $cache = new CacheRepository($this->db, new UnlockLedger($this->db, $publisher));
        $cache->write('steam-game-names', ['names' => [10 => 'Test game']]);
        $old = ['api_name' => 'a', 'name' => 'First', 'achieved' => true, 'unlock_time' => 100];
        $new = ['api_name' => 'b', 'name' => 'Second'] + $old;
        $key = 'achievements-peter-10';
        $cache->write($key, ['data' => ['achievements' => [$old]]], 200);
        self::assertSame(0, $client->getRequestsCount());
        $cache->write($key, ['data' => ['achievements' => [$old, $new]]]);
        $cache->write($key, ['data' => ['achievements' => [$old, $new]]]);
        self::assertSame(1, $client->getRequestsCount());
        parse_str($response->getRequestOptions()['body'], $body);
        self::assertSame('urn:battle:achievements', $body['topic']);
        self::assertSame(
            ['player' => 'Peter', 'achievement' => 'Second', 'game' => 'Test game'],
            json_decode($body['data'], true, 512, JSON_THROW_ON_ERROR),
        );
    }

    public function testSettingsProtectSteamKey(): void
    {
        $settings = new Settings($this->store, 'testing');
        $key = bin2hex(random_bytes(16));
        $preferences = new Preferences();
        $preferences->apiKey = $key;
        $settings->save($preferences);
        self::assertNotSame($key, $this->store->read('preferences')['STEAM_API_KEY']);
        self::assertSame($key, $settings->load()->apiKey);
    }

    public function testPushRequiresTrustedOrigin(): void
    {
        $this->expectException(BadRequestHttpException::class);
        new SubscriptionRequest(
            'https://fcm.googleapis.com.example.org/test',
            new KeysRequest(str_repeat('a', 87), str_repeat('a', 22)),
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

    public function testRarityAndCompletion(): void
    {
        $points = new AchievementPoints(10, 30, 1.5, 1, 0.1, 25, 10);
        self::assertSame(10.0, $points->forUnlock(30, null));
        self::assertSame(25.0, $points->forGame($points->forUnlock(30, 10), true));
        self::assertLessThan(10, $points->forUnlock(100, null));
    }
}
