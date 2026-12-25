<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\Mouvement;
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
    ): Mouvement {
        $mouvement = (new Mouvement())
            ->setType($type)
            ->setDescription($description)
            ->setUser($this->security->getUser())
            ->setDetails($details);

        if ($objet !== null) {
            $mouvement->setObjet($objet::class);
            if (method_exists($objet, 'getId')) {
                $mouvement->setObjetId($objet->getId());
            }
        }

        $this->entityManager->persist($mouvement);

        return $mouvement;
    }
}
