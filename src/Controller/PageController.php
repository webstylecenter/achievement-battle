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
    #[Route('/', methods: ['GET'])]
    #[Route('/admin/', methods: ['GET'])]
    #[Route('/notifications', methods: ['GET'])]
    public function page(string $rootDirectory): Response
    {
        $page = file_get_contents($rootDirectory . '/public/build/index.html');

        return new Response($page ?: 'Run npm run build', $page ? 200 : 503, ['Cache-Control' => 'no-store']);
    }

    #[Route('/admin/login', name: 'login', methods: ['GET', 'POST'])]
    public function login(CsrfTokenManagerInterface $csrf, AuthenticationUtils $auth): Response
    {
        $token = htmlspecialchars($csrf->getToken('authenticate')->getValue());
        $error = $auth->getLastAuthenticationError() ? 'Login failed. Please try again.' : '';

        return new Response(<<<HTML
            <!doctype html><html lang="en"><meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Achievement Battle · Admin</title>
            <style>
            body{font:18px system-ui;background:#101222;color:white;max-width:22rem;margin:14vh auto;padding:1rem}
            input,button{box-sizing:border-box;width:100%;padding:1rem;margin:1rem 0;border-radius:.6rem;border:none}
            button{background:#ffcf47;font-weight:bold;cursor:pointer}
            </style>
            <form method="post"><h1>Achievement Battle</h1><p role="alert">$error</p>
            <input type="hidden" name="_csrf_token" value="$token">
            <label>Username<input name="_username" value="admin" autocomplete="username" required></label>
            <label>Password<input type="password" name="_password" autocomplete="current-password" required></label>
            <button>Sign in</button></form></html>
            HTML);
    }
}
