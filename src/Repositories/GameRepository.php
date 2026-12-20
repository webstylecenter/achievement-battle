<?php

declare(strict_types=1);

namespace AchievementBattle\Repositories;

use AchievementBattle\Battle\Dto\ExcludedGame;
use AchievementBattle\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Game> */
final class GameRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    /**
     * @return array<int,string>
     * @throws \Doctrine\DBAL\Exception
     */
    public function covers(): array
    {
        $builder = $this->createQueryBuilder('game');
        $games = $builder->select('game.id', 'game.cover')
            ->where($builder->expr()->isNotNull('game.cover'))
            ->getQuery()->getArrayResult();
        $covers = [];
        foreach ($games as $game) {
            if (is_array($game) && is_int($game['id'] ?? null) && is_string($game['cover'] ?? null)) {
                $covers[$game['id']] = $game['cover'];
            }
        }

        return $covers;
    }

    /**
     * @return array<int,string>
     * @throws \UnexpectedValueException
     * @throws \Doctrine\DBAL\Exception
     */
    public function ignored(): array
    {
        $names = [];
        foreach ($this->findBy(['ignored' => true]) as $game) {
            $names[$game->id] = $game->name;
        }

        return $names;
    }

    /**
     * @param array<int,string> $names
     * @throws \Doctrine\DBAL\Exception
     */
    public function syncNames(array $names): void
    {
        $known = [];
        foreach ($this->findAll() as $game) {
            $known[$game->id] = $game;
        }
        foreach ($names as $id => $name) {
            if (!isset($known[$id])) {
                $this->getEntityManager()->persist(new Game($id, $name));
            } else {
                $known[$id]->rename($name);
            }
        }
        $this->save();
    }

    /**
     * @param list<ExcludedGame> $exclusions
     * @throws \UnexpectedValueException
     * @throws \Doctrine\DBAL\Exception
     */
    public function replaceExclusions(array $exclusions): void
    {
        foreach ($this->findBy(['ignored' => true]) as $game) {
            $game->ignored = false;
        }
        foreach ($exclusions as $excluded) {
            $game = $this->find($excluded->app_id) ?? new Game($excluded->app_id, $excluded->name);
            $game->ignored = true;
            $this->getEntityManager()->persist($game);
        }
        $this->save();
    }

    /** @throws \Doctrine\DBAL\Exception */
    public function byId(int $id): ?Game
    {
        return $this->find($id);
    }

    /**
     * @return list<Game>
     * @throws \Doctrine\DBAL\Exception
     * @throws \UnexpectedValueException
     */
    public function forThumbnailCheck(bool $all): array
    {
        return $this->findBy($all ? [] : ['checked' => false]);
    }

    /** @throws \Doctrine\DBAL\Exception */
    public function save(): void
    {
        $this->getEntityManager()->flush();
    }
}
