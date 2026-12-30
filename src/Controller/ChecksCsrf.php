<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfToken;

/**
 * Vérification CSRF pour les actions en GET+POST (un formulaire et sa
 * soumission sur la même route), où #[IsCsrfTokenValid] bloquerait le GET.
 * La classe qui l'utilise injecte CsrfTokenManagerInterface $csrf.
 * Sur les routes POST-only, préférer #[IsCsrfTokenValid(tokenKey: '_csrf_token')].
 */
trait ChecksCsrf
{
    private function checkCsrf(Request $request, string $id): void
    {
        if (!$this->csrf->isTokenValid(new CsrfToken($id, (string) $request->request->get('_csrf_token')))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
