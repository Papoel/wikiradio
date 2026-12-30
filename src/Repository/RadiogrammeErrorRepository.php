<?php

namespace App\Repository;

use App\Entity\RadiogrammeError;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RadiogrammeError>
 */
class RadiogrammeErrorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RadiogrammeError::class);
    }

    public const int PER_PAGE = 50;

    /**
     * Trouve les erreurs non résolues
     *
     * @return RadiogrammeError[]
     */
    public function findUnresolved(): array
    {
        /** @var list<RadiogrammeError> $resultat */
        $resultat = $this->createQueryBuilder('r')
            ->andWhere('r.isResolved = :resolved')
            ->setParameter('resolved', false)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $resultat;
    }

    /**
     * @param list<string>|null $sites null = tous les sites, [] = aucun
     */
    public function countUnresolved(?array $sites = null): int
    {
        return (int) $this->qbUnresolved([], $sites)
            ->select('COUNT(r.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Recherche paginée des erreurs non résolues.
     *
     * @param array{motif?: string, fichier?: string} $filtres
     * @param list<string>|null                     $sites   null = tous les sites, [] = aucun
     *
     * @return array{items: list<RadiogrammeError>, total: int, page: int, pages: int}
     */
    public function searchUnresolved(array $filtres, int $page = 1, ?array $sites = null): array
    {
        $qb = $this->qbUnresolved($filtres, $sites)
            ->orderBy('r.fichier', 'ASC')
            ->addOrderBy('r.ligneSource', 'ASC')
            ->addOrderBy('r.id', 'ASC')
            ->setFirstResult(($page - 1) * self::PER_PAGE)
            ->setMaxResults(self::PER_PAGE);

        $paginator = new Paginator($qb->getQuery());
        $total = count($paginator);

        /** @var list<RadiogrammeError> $items */
        $items = iterator_to_array($paginator);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ];
    }

    /**
     * Toutes les erreurs non résolues correspondant aux filtres, sans pagination
     * (portée « lignes filtrées » de la correction en masse).
     *
     * @param array{motif?: string, fichier?: string} $filtres
     * @param list<string>|null                     $sites   null = tous les sites, [] = aucun
     *
     * @return RadiogrammeError[]
     */
    public function unresolvedMatching(array $filtres, ?array $sites = null): array
    {
        /** @var list<RadiogrammeError> $resultat */
        $resultat = $this->qbUnresolved($filtres, $sites)->orderBy('r.id', 'ASC')->getQuery()->getResult();

        return $resultat;
    }

    /**
     * @param array{motif?: string, fichier?: string} $filtres
     * @param list<string>|null                     $sites   null = tous les sites, [] = aucun
     */
    private function qbUnresolved(array $filtres, ?array $sites = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('r')
            ->andWhere('r.isResolved = :resolved')
            ->setParameter('resolved', false);

        if ($sites !== null) {
            $qb->andWhere($sites === [] ? '1 = 0' : 'r.site IN (:sitesScope)');
            if ($sites !== []) {
                $qb->setParameter('sitesScope', $sites);
            }
        }

        if (!empty($filtres['motif'])) {
            $qb->andWhere('r.errorType = :motif')->setParameter('motif', $filtres['motif']);
        }
        if (!empty($filtres['fichier'])) {
            $qb->andWhere('r.fichier LIKE :fichier')->setParameter('fichier', '%' . addcslashes($filtres['fichier'], '%_') . '%');
        }

        return $qb;
    }

    /**
     * Motifs des erreurs non résolues avec leur nombre de lignes, pour les filtres de la liste.
     *
     * @param list<string>|null $sites null = tous les sites, [] = aucun
     *
     * @return array<string, int> motif => nombre, du plus fréquent au plus rare
     */
    public function motifsAvecCompteurs(?array $sites = null): array
    {
        /** @var list<array{motif: string, n: string|int}> $lignes */
        $lignes = $this->qbUnresolved([], $sites)
            ->select('r.errorType AS motif, COUNT(r.id) AS n')
            ->groupBy('r.errorType')
            ->orderBy('n', 'DESC')
            ->getQuery()
            ->getArrayResult();

        $compteurs = [];
        foreach ($lignes as $row) {
            $compteurs[$row['motif']] = (int) $row['n'];
        }

        return $compteurs;
    }

    /**
     * Marque toutes les erreurs résolues comme traitées
     */
    public function markResolvedAsProcessed(): int
    {
        $affectees = $this->createQueryBuilder('r')
            ->update()
            ->set('r.isResolved', ':resolved')
            ->where('r.updatedAt IS NOT NULL')
            ->setParameter('resolved', true)
            ->getQuery()
            ->execute();

        return is_int($affectees) ? $affectees : 0;
    }

    /**
     * Trouve les erreurs par type
     *
     * @return RadiogrammeError[]
     */
    public function findByErrorType(string $errorType): array
    {
        /** @var list<RadiogrammeError> $resultat */
        $resultat = $this->createQueryBuilder('r')
            ->andWhere('r.errorType = :errorType')
            ->setParameter('errorType', $errorType)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $resultat;
    }
}
