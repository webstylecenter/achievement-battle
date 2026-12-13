<?php

declare(strict_types=1);

namespace AchievementBattle\Command;

use AchievementBattle\Entity\Game;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AsCommand('battle:thumbnails', 'Check Steam headers independently of uploaded covers')]
final readonly class ThumbnailsCommand
{
    public function __construct(private EntityManagerInterface $em, private HttpClientInterface $http)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Option] bool $all = false): int
    {
        $games = $this->em->getRepository(Game::class)->findBy($all ? [] : ['missing' => null]);
        $checked = 0;
        foreach ($games as $game) {
            $url = sprintf('https://cdn.akamai.steamstatic.com/steam/apps/%d/header.jpg', $game->getId());
            try {
                $response = $this->http->request('HEAD', $url, ['timeout' => 6]);
                $status = $response->getStatusCode();
                if ($status === 429) {
                    break;
                }
                if ($status === 200 && str_starts_with($response->getHeaders()['content-type'][0] ?? '', 'image/')) {
                    $game->setMissing(false);
                } elseif ($status === 404 || $status === 410) {
                    $game->setMissing(true);
                } else {
                    continue;
                }
                ++$checked;
                $this->em->flush();
            } catch (TransportExceptionInterface) {
                continue;
            }
        }
        $io->writeln(sprintf('Verified %d / %d covers.', $checked, count($games)));

        return $checked === count($games) ? 0 : 1;
    }
}
