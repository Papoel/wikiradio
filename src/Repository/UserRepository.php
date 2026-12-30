<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Admins de site dont le périmètre contient ce site
     * (roles et sites sont des tableaux JSON).
     *
     * @return User[]
     */
    public function findAdminsDuSite(string $site): array
    {
        /** @var list<User> $resultat */
        $resultat = $this->createQueryBuilder('u')
            ->andWhere('u.roles LIKE :role')->setParameter('role', '%"ROLE_ADMIN"%')
            ->andWhere('u.sites LIKE :site')->setParameter('site', '%"' . $site . '"%')
            ->getQuery()
            ->getResult();

        return $resultat;
    }

    /**
     * Comptes responsables d'entreprise, proposés dans le formulaire de lot.
     *
     * @return User[]
     */
    public function findResponsables(): array
    {
        /** @var list<User> $resultat */
        $resultat = $this->createQueryBuilder('u')
            ->andWhere('u.roles LIKE :role')->setParameter('role', '%"ROLE_RESPONSABLE"%')
            ->orderBy('u.nom', 'ASC')
            ->addOrderBy('u.email', 'ASC')
            ->getQuery()
            ->getResult();

        return $resultat;
    }
}
