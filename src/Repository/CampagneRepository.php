<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Campagne;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Campagne>
 */
class CampagneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Campagne::class);
    }

    /**
     * @param list<string>|null $sites sites autorisés, null = tous
     *
     * @return Campagne[]
     */
    public function findRecent(?array $sites = null): array
    {
        $qb = $this->createQueryBuilder('c')->orderBy('c.createdAt', 'DESC');
        if ($sites !== null) {
            if ($sites === []) {
                return [];
            }
            $qb->andWhere('c.site IN (:sitesScope)')->setParameter('sitesScope', $sites);
        }

        /** @var list<Campagne> $resultat */
        $resultat = $qb->getQuery()
            ->getResult();

        return $resultat;
    }
}
