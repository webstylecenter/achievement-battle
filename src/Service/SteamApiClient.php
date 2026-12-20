<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Steam\Dto\AchievementData;
use AchievementBattle\Steam\Dto\EarnedAchievement;
use AchievementBattle\Steam\Dto\FetchResult;
use AchievementBattle\Steam\Dto\PercentageResponse;
use AchievementBattle\Steam\Dto\PlayerStats;
use AchievementBattle\Steam\Dto\StatsResponse;
use AchievementBattle\Steam\Dto\SteamEnvelope;
use AchievementBattle\Steam\Dto\SteamGame;
use AchievementBattle\Steam\Dto\SteamPlayer;
use AchievementBattle\Steam\Dto\SteamResponse;
use AchievementBattle\Steam\Dto\SteamResult;
use RuntimeException;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class SteamApiClient
{
    private const string BASE = 'https://api.steampowered.com/';

    public function __construct(
        private AppConfig $config,
        private HttpClientInterface $http,
        private SerializerInterface $serializer,
    ) {
    }

    /**
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    public function resolveVanityUrl(string $vanityUrl): string
    {
        $response = $this->get('ISteamUser/ResolveVanityURL/v1', ['vanityurl' => $vanityUrl]);
        if ($response->success !== 1 || !$response->steamid) {
            throw new RuntimeException('Unable to resolve Steam vanity profile.');
        }

        return $response->steamid;
    }

    /**
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    public function playerSummary(string $steamId): SteamPlayer
    {
        $response = $this->get('ISteamUser/GetPlayerSummaries/v2', ['steamids' => $steamId]);

        return $response->players[0] ?? throw new RuntimeException('No public Steam profile returned.');
    }

    /**
     * @return list<SteamGame>
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    public function ownedGames(string $steamId): array
    {
        $response = $this->get('IPlayerService/GetOwnedGames/v1', [
            'steamid' => $steamId,
            'include_appinfo' => 'true',
            'include_played_free_games' => 'true',
            'include_free_sub' => 'true',
            'skip_unvetted_apps' => 'false',
            'include_family_licenses' => 'true',
            'language' => $this->config->steamLanguage(),
        ]);

        return $response->games ?? throw new RuntimeException('Steam game details may be private.');
    }

    /**
     * @return list<SteamGame>
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    public function recentlyPlayedGames(int $count, string $steamId): array
    {
        return $this->get('IPlayerService/GetRecentlyPlayedGames/v1', [
            'count' => (string) $count,
            'steamid' => $steamId,
        ])->games ?? [];
    }

    /**
     * @param array<string,string> $parameters
     * @throws \RuntimeException
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    private function get(string $endpoint, array $parameters): SteamResponse
    {
        $result = $this->request($endpoint, $parameters);
        if ($result->status !== 200) {
            throw new RuntimeException(sprintf('Steam request failed for %s (%d).', $endpoint, $result->status));
        }

        return $this->serializer->deserialize($result->body, SteamEnvelope::class, 'json')->response
            ?? throw new RuntimeException('Missing Steam response.');
    }

    /**
     * @param array<string,string> $parameters
     * @throws \RuntimeException
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    private function request(string $endpoint, array $parameters): SteamResult
    {
        $key = $this->config->steamApiKey();
        if ($key === '') {
            throw new RuntimeException('Configure the Steam API key in the administration panel.');
        }
        $options = [
            'max_redirects' => 0,
            'query' => ['key' => $key, 'format' => 'json'] + $parameters,
            'timeout' => 25,
        ];
        $attempt = 0;
        do {
            if ($attempt > 0) {
                $this->retryDelay($attempt);
            }
            try {
                $response = $this->http->request('GET', self::BASE . $endpoint . '/', $options);
                $result = new SteamResult($response->getContent(false), $response->getStatusCode());
            } catch (TransportExceptionInterface) {
                $result = new SteamResult('', 0);
            }
            ++$attempt;
        } while (($result->status === 0 || $result->status >= 500) && $attempt < $this->config->steamRetryCount());

        return $result;
    }

    /**
     * @throws \RuntimeException
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    public function fetchAchievements(int $appId, string $steamId): FetchResult
    {
        $result = $this->request('ISteamUserStats/GetPlayerAchievements/v1', [
            'appid' => (string) $appId,
            'l' => $this->config->steamLanguage(),
            'steamid' => $steamId,
        ]);
        $status = $result->status;
        if ($status === 401) {
            throw new RuntimeException('Steam rejected the API key.');
        }
        try {
            $stats = $this->serializer->deserialize($result->body, StatsResponse::class, 'json')->playerstats;
        } catch (ExceptionInterface) {
            $stats = null;
        }
        $error = strtolower($stats->error ?? '');
        $limited = $status === 429 || ($status === 403 && $this->looksRateLimited($error));
        $private = $status === 403 && str_contains($error, 'profile is not public');
        $data = null;
        if (!$limited && !$private) {
            if ($stats?->success && $status === 200) {
                $data = $this->normalize($stats);
            } elseif (
                in_array($status, [400, 404], true)
                || str_contains($error, 'no stats') || str_contains($error, 'has no achievements')
            ) {
                $data = new AchievementData();
            }
        }

        return new FetchResult($data, $private, $limited, $error ?: 'HTTP ' . $status, $status);
    }

    private function looksRateLimited(string $error): bool
    {
        return $error === '' || str_contains($error, 'rate') || str_contains($error, 'too many')
            || str_contains($error, 'limit') || str_contains($error, 'temporar');
    }

    private function normalize(PlayerStats $stats): AchievementData
    {
        $items = [];
        $unlocked = 0;
        foreach ($stats->achievements as $item) {
            $achieved = $item->achieved === 1;
            $unlocked += (int) $achieved;
            $items[] = new EarnedAchievement(
                achieved: $achieved,
                api_name: $item->apiname,
                description: $item->description,
                name: $item->name ?? $item->apiname ?? 'Unknown achievement',
                unlock_time: $item->unlocktime,
            );
        }

        return new AchievementData($items, count($items), $unlocked);
    }

    /**
     * @param list<int> $appIds
     * @return iterable<int,PercentageResponse>
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     */
    public function globalAchievementPercentagesBatch(array $appIds): iterable
    {
        $attempt = 0;
        while ($appIds !== [] && $attempt < $this->config->steamRetryCount()) {
            if ($attempt > 0) {
                $this->retryDelay($attempt);
            }
            $chunks = array_chunk($appIds, max(1, $this->config->steamConcurrency()));
            $appIds = [];
            foreach ($chunks as $index => $chunk) {
                if ($index > 0) {
                    usleep($this->config->steamBatchDelayMilliseconds() * 1000);
                }
                $requests = [];
                foreach ($chunk as $id) {
                    try {
                        $requests[$id] = $this->http->request(
                            'GET',
                            self::BASE . 'ISteamUserStats/GetGlobalAchievementPercentagesForApp/v2/',
                            ['query' => ['gameid' => $id, 'format' => 'json'], 'timeout' => 25],
                        );
                    } catch (TransportExceptionInterface) {
                        $appIds[] = $id;
                    }
                }
                foreach ($requests as $id => $response) {
                    try {
                        $status = $response->getStatusCode();
                        if ($status === 200) {
                            yield $id => $this->serializer->deserialize(
                                $response->getContent(false),
                                PercentageResponse::class,
                                'json',
                            );
                        } elseif ($status === 429 || $status >= 500) {
                            $appIds[] = $id;
                        }
                    } catch (TransportExceptionInterface | ExceptionInterface) {
                        $appIds[] = $id;
                    }
                }
            }
            ++$attempt;
        }
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\BadRequestHttpException
     */
    private function retryDelay(int $attempt): void
    {
        $milliseconds = max(500, $this->config->steamBatchDelayMilliseconds()) * 2 ** ($attempt - 1);
        usleep((int) (min(8000, $milliseconds) * 1000));
    }
}
