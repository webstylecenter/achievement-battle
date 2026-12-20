<?php

declare(strict_types=1);

namespace AchievementBattle\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class PageController extends AbstractController
{
    /**
     * @throws \InvalidArgumentException
     */
    #[Route('/', methods: ['GET'])]
    #[Route('/admin/', methods: ['GET'])]
    #[Route('/notifications', methods: ['GET'])]
    public function page(string $rootDirectory): Response
    {
        $page = file_get_contents($rootDirectory . '/public/build/index.html');

        return new Response($page ?: 'Run npm run build', $page ? 200 : 503, ['Cache-Control' => 'no-store']);
    }

    /**
     * @throws \InvalidArgumentException
     */
    #[Route('/admin/login', name: 'login', methods: ['GET', 'POST'])]
    public function login(
        AuthenticationUtils $auth,
        CsrfTokenManagerInterface $csrf,
        string $rootDirectory,
    ): Response {
        $page = $this->page($rootDirectory);
        $token = htmlspecialchars($csrf->getToken('authenticate')->getValue());
        $failed = $auth->getLastAuthenticationError() ? '1' : '0';

        return $page->setContent(str_replace(
            'id="app"',
            sprintf('id="app" data-token="%s" data-failed="%s"', $token, $failed),
            (string) $page->getContent(),
        ));
    }
}
