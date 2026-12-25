<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Emprunt;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Emprunt>
 */
class EmpruntRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Emprunt::class);
    }

    /**
     * Emprunts non retournés dont la date de retour prévue est dépassée.
     *
     * @return Emprunt[]
     */
    public function findEnRetard(): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.dateRetourEffective IS NULL')
            ->andWhere('e.dateRetourPrevue < :today')
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->orderBy('e.dateRetourPrevue', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Emprunt[]
     */
    public function findEnCours(): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.dateRetourEffective IS NULL')
            ->orderBy('e.dateRetourPrevue', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countEnCours(): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.dateRetourEffective IS NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
