<?php

declare(strict_types=1);

namespace AchievementBattle\Service;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final readonly class EditGuard
{
    public function __construct(private CsrfTokenManagerInterface $csrf, private RequestStack $requests)
    {
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     */
    public function check(): void
    {
        $token = $this->requests->getCurrentRequest()?->headers->get('X-CSRF-Token');
        if (!$token || !$this->csrf->isTokenValid(new CsrfToken('edit', $token))) {
            throw new AccessDeniedHttpException();
        }
    }
}
