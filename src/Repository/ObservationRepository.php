<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Observation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Observation>
 */
class ObservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Observation::class);
    }

    /**
     * Observations des boîtes de ces sites, plus récentes en premier.
     * $sites null = tous les sites.
     *
     * @param list<string>|null $sites
     * @return Observation[]
     */
    public function findForSites(?array $sites, ?string $statut = null, int $limit = 100): array
    {
        $qb = $this->createQueryBuilder('o')
            ->join('o.boite', 'b')
            ->orderBy('o.statut', 'ASC')
            ->addOrderBy('o.createdAt', 'DESC')
            ->setMaxResults($limit);

        if ($sites !== null) {
            $qb->andWhere('b.site IN (:sites)')->setParameter('sites', $sites);
        }
        if ($statut !== null) {
            $qb->andWhere('o.statut = :statut')->setParameter('statut', $statut);
        }

        /** @var list<Observation> $resultat */
        $resultat = $qb->getQuery()
            ->getResult();

        return $resultat;
    }

    /**
     * Signalements non traités sur les boîtes de ces sites (badge de la nav).
     *
     * @param list<string>|null $sites
     */
    public function countEnAttente(?array $sites): int
    {
        $qb = $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->join('o.boite', 'b')
            ->andWhere('o.statut = :statut')
            ->setParameter('statut', Observation::STATUT_EN_ATTENTE);

        if ($sites !== null) {
            $qb->andWhere('b.site IN (:sites)')->setParameter('sites', $sites);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Compteurs par statut sur les boîtes de ces sites (cartes du tableau de bord).
     * $sites null = tous les sites.
     *
     * @param list<string>|null $sites
     * @return array{en_attente: int, traitee: int}
     */
    public function countParStatut(?array $sites): array
    {
        $qb = $this->createQueryBuilder('o')
            ->select('o.statut', 'COUNT(o.id) AS n')
            ->join('o.boite', 'b')
            ->groupBy('o.statut');

        if ($sites !== null) {
            $qb->andWhere('b.site IN (:sites)')->setParameter('sites', $sites);
        }

        $compteurs = [Observation::STATUT_EN_ATTENTE => 0, Observation::STATUT_TRAITEE => 0];
        /** @var list<array{statut: string, n: string|int}> $lignes */
        $lignes = $qb->getQuery()->getResult();
        foreach ($lignes as $r) {
            if (isset($compteurs[$r['statut']])) {
                $compteurs[$r['statut']] = (int) $r['n'];
            }
        }

        return $compteurs;
    }
}
