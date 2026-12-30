<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\KeyManagement\BlindIndexInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        #[Autowire(service: 'app.blind_index.user_email')]
        private readonly BlindIndexInterface $emailIndex,
    ) {
        parent::__construct($registry, User::class);
    }

    /**
     * Recherche par e-mail via la blind index : la colonne chiffrée n'est
     * pas recherchable, on compare les tags.
     */
    public function findOneByEmail(string $email): ?User
    {
        return $this->findOneBy(['emailIndex' => $this->emailIndex->of(mb_strtolower($email))]);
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
            ->getQuery()
            ->getResult();

        // u.email est chiffré : le tri (nom, e-mail) se fait en PHP après déchiffrement.
        usort($resultat, static fn (User $gauche, User $droite): int =>
            ($gauche->getNom() ?? '') <=> ($droite->getNom() ?? '') ?: $gauche->getEmail() <=> $droite->getEmail());

        return $resultat;
    }
}
