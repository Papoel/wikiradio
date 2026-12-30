<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\Mouvement;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;

class AuditLogger
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Security $security,
    ) {
    }

    /**
     * @param array<string, mixed>|null $details
     */
    public function log(
        string $type,
        string $description,
        ?object $objet = null,
        ?array $details = null,
    ): void {
        $mouvement = (new Mouvement())
            ->setType($type)
            ->setDescription($description)
            ->setUser(($user = $this->security->getUser()) instanceof User ? $user : null)
            ->setDetails($details);

        if ($objet !== null) {
            $mouvement->setObjet($objet::class);
            if (method_exists($objet, 'getId')) {
                $mouvement->setObjetId(is_int($objet->getId()) ? $objet->getId() : null);
            }
        }

        $this->entityManager->persist($mouvement);
    }
}
