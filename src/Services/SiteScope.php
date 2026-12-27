<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Périmètre des sites visibles par l'utilisateur courant.
 * null = tous les sites (super administrateur ou anonyme, déjà filtré par le firewall).
 */
class SiteScope
{
    public function __construct(
        private readonly Security $security,
    ) {
    }

    /**
     * @return list<string>|null
     */
    public function sites(): ?array
    {
        $user = $this->security->getUser();

        return $user instanceof User && !$user->isSuperAdmin() ? $user->getSites() : null;
    }

    public function autorise(string $site): bool
    {
        $sites = $this->sites();

        return $sites === null || in_array($site, $sites, true);
    }

    public function verifier(string $site): void
    {
        if (!$this->autorise($site)) {
            throw new AccessDeniedException("Accès au site {$site} non autorisé.");
        }
    }
}
