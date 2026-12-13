<?php

declare(strict_types=1);

namespace AchievementBattle\Admin;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final readonly class EditGuard
{
    public function __construct(private RequestStack $requests, private CsrfTokenManagerInterface $csrf)
    {
    }

    public function check(): void
    {
        $token = $this->requests->getCurrentRequest()?->headers->get('X-CSRF-Token');
        if (!$token || !$this->csrf->isTokenValid(new CsrfToken('edit', $token))) {
            throw new AccessDeniedHttpException();
        }
    }
}
