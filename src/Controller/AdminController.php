<?php

declare(strict_types=1);

namespace AchievementBattle\Controller;

use AchievementBattle\Admin\Images;
use AchievementBattle\Admin\Settings;
use AchievementBattle\Api\SettingsRequest;
use AchievementBattle\AppConfig;
use AchievementBattle\Entity\Game;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[Route('/admin')]
final class AdminController extends AbstractController
{
    public function __construct(private readonly Images $images)
    {
    }

    #[Route('/settings', methods: ['GET'])]
    public function settings(AppConfig $config, CsrfTokenManagerInterface $csrf): JsonResponse
    {
        $values = ['STEAM_LANGUAGE' => $config->steamLanguage()];
        foreach (SettingsRequest::RANGES as $key => $range) {
            $values[$key] = $config->envString($key);
        }

        return new JsonResponse([
            'values' => $values,
            'ranges' => SettingsRequest::RANGES,
            'portraits' => array_column($config->players(), 'fighter_image', 'key'),
            'hasKey' => $config->steamApiKey() !== '',
            'token' => $csrf->getToken('edit')->getValue(),
            'logout' => $csrf->getToken('logout')->getValue(),
        ]);
    }

    #[Route('/settings', methods: ['POST'])]
    public function save(Request $request, Settings $settings, AppConfig $config): JsonResponse
    {
        $this->check($request);
        $values = SettingsRequest::from($request->request->all())->values + $settings->values();
        foreach ($config->players() as $player) {
            $key = 'portrait_' . $player['key'];
            $file = $request->files->get($key);
            if ($file instanceof UploadedFile) {
                $values[$key] = $this->images->store($file);
            } elseif ($request->request->getBoolean('reset_' . $key)) {
                unset($values[$key]);
            }
        }
        $settings->save($values);

        return new JsonResponse(['saved' => true]);
    }

    #[Route('/games/{id}', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function game(int $id, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $this->check($request);
        $game = $em->find(Game::class, $id) ?? throw $this->createNotFoundException();
        $file = $request->files->get('cover');
        if ($file instanceof UploadedFile) {
            $game->setCover($this->images->store($file));
        } elseif ($request->request->getBoolean('reset')) {
            $game->setCover(null);
        }
        $game->setIgnored($request->request->getBoolean('ignored'));
        $em->flush();

        return new JsonResponse(['saved' => true]);
    }

    private function check(Request $request): void
    {
        if (!$this->isCsrfTokenValid('edit', $request->headers->get('X-CSRF-Token'))) {
            throw $this->createAccessDeniedException();
        }
    }
}
