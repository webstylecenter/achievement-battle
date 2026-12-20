<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use AchievementBattle\Admin\Dto\FeaturedGame;
use AchievementBattle\Admin\Dto\Response\SteamChoice;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

final readonly class SteamCatalogue
{
    public function __construct(private HttpClientInterface $http)
    {
    }

    /**
     * @return list<SteamChoice>
     * @throws BadRequestHttpException
     * @throws ServiceUnavailableHttpException
     */
    public function search(string $term): array
    {
        $term = trim($term);
        if ($term === '' || mb_strlen($term) > 100) {
            throw new BadRequestHttpException('Enter a game title.');
        }

        try {
            $items = $this->request('storesearch', ['term' => $term])->toArray()['items'] ?? null;
        } catch (ExceptionInterface) {
            throw new ServiceUnavailableHttpException(null, 'Steam Store unavailable.');
        }
        if (!is_array($items)) {
            throw new ServiceUnavailableHttpException();
        }

        $results = [];
        foreach ($items as $item) {
            if (
                is_array($item) && ($item['type'] ?? null) === 'app'
                && is_int($item['id'] ?? null) && is_string($item['name'] ?? null)
            ) {
                $results[] = new SteamChoice($item['id'], $item['name']);
            }
        }

        return $results;
    }

    /**
     * @throws BadRequestHttpException
     * @throws ServiceUnavailableHttpException
     */
    public function game(int $id): FeaturedGame
    {
        try {
            $app = $this->request('appdetails', ['appids' => (string) $id])->toArray()[$id] ?? null;
        } catch (ExceptionInterface) {
            throw new ServiceUnavailableHttpException(null, 'Steam Store unavailable.');
        }
        $data = is_array($app) ? ($app['data'] ?? null) : null;
        $achievements = is_array($data) ? ($data['achievements'] ?? null) : null;
        $total = is_array($achievements) ? ($achievements['total'] ?? null) : null;
        if (
            !is_array($data) || ($data['type'] ?? null) !== 'game' || !is_string($data['name'] ?? null)
            || !is_int($total) || $total < 1
        ) {
            throw new BadRequestHttpException('No Steam achievements available for this game.');
        }

        return new FeaturedGame($id, $data['name'], $total);
    }

    /**
     * @param array<string,string> $query
     * @throws ServiceUnavailableHttpException
     */
    private function request(string $endpoint, array $query): ResponseInterface
    {
        try {
            return $this->http->request('GET', 'https://store.steampowered.com/api/' . $endpoint . '/', [
                'max_duration' => 6,
                'max_redirects' => 0,
                'query' => $query + ['cc' => 'NL', 'l' => 'english'],
            ]);
        } catch (ExceptionInterface) {
            throw new ServiceUnavailableHttpException(null, 'Steam Store unavailable.');
        }
    }
}
