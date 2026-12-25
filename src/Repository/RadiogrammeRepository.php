<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Radiogramme;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Radiogramme>
 */
class RadiogrammeRepository extends ServiceEntityRepository
{
    public const int PER_PAGE = 50;

    /** Filtres à correspondance exacte */
    private const array EXACT_FILTERS = ['site', 'tranche', 'systeme', 'visite', 'traversee'];

    /** Filtres en « contient » */
    private const array LIKE_FILTERS = ['repere', 'iso', 'boite', 'armoire', 'etagere', 'ligne', 'bigramme'];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Radiogramme::class);
    }

    /**
     * Recherche paginée de radiogrammes.
     *
     * @param array<string, string> $criteria critères issus de la query string
     *
     * @return array{items: list<Radiogramme>, total: int, page: int, pages: int}
     */
    public function search(array $criteria, int $page = 1): array
    {
        $qb = $this->buildSearchQuery($criteria);
        $qb->orderBy('r.tranche', 'ASC')
            ->addOrderBy('r.systeme', 'ASC')
            ->addOrderBy('r.repere', 'ASC')
            ->addOrderBy('r.id', 'ASC')
            ->setFirstResult(($page - 1) * self::PER_PAGE)
            ->setMaxResults(self::PER_PAGE);

        $paginator = new Paginator($qb->getQuery());
        $total = count($paginator);

        return [
            'items' => iterator_to_array($paginator),
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ];
    }

    /**
     * Compte le nombre de résultats pour un critère donné (sans pagination).
     *
     * @param array<string, string> $criteria
     */
    public function countByCriteria(array $criteria): int
    {
        return (int) $this->buildSearchQuery($criteria)
            ->select('COUNT(r.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Valeurs distinctes pour alimenter les listes déroulantes des filtres.
     *
     * @return array{tranches: list<int>, systemes: list<string>, sites: list<string>, visites: list<string>, annees: list<string>}
     */
    public function getFilterOptions(): array
    {
        $scalar = fn (string $field): array => array_map(
            static fn (array $row): string => (string) current($row),
            $this->createQueryBuilder('r')
                ->select('DISTINCT r.' . $field)
                ->where('r.' . $field . ' IS NOT NULL')
                ->orderBy('r.' . $field, 'ASC')
                ->getQuery()
                ->getArrayResult()
        );

        $annees = array_map(
            'strval',
            $this->getEntityManager()->getConnection()
                ->executeQuery('SELECT DISTINCT YEAR(date) AS y FROM radiogrammes WHERE date IS NOT NULL ORDER BY y DESC')
                ->fetchFirstColumn()
        );

        return [
            'tranches' => $scalar('tranche'),
            'systemes' => $scalar('systeme'),
            'sites' => $scalar('site'),
            'visites' => $scalar('visite'),
            'annees' => $annees,
        ];
    }

    /**
     * @param array<string, string> $criteria
     */
    private function buildSearchQuery(array $criteria): QueryBuilder
    {
        $qb = $this->createQueryBuilder('r');

        foreach (self::EXACT_FILTERS as $field) {
            if (!empty($criteria[$field])) {
                $value = $criteria[$field];
                $qb->andWhere('r.' . $field . ' = :' . $field)
                    ->setParameter($field, $field === 'tranche' ? (int) $value : $value);
            }
        }

        foreach (self::LIKE_FILTERS as $field) {
            if (!empty($criteria[$field])) {
                $qb->andWhere('r.' . $field . ' LIKE :' . $field)
                    ->setParameter($field, '%' . addcslashes($criteria[$field], '%_') . '%');
            }
        }

        if (!empty($criteria['annee']) && ctype_digit($criteria['annee'])) {
            $year = (int) $criteria['annee'];
            $qb->andWhere('r.date >= :anneeDebut AND r.date < :anneeFin')
                ->setParameter('anneeDebut', new \DateTimeImmutable("$year-01-01"))
                ->setParameter('anneeFin', new \DateTimeImmutable(($year + 1) . '-01-01'));
        }

        return $qb;
    }
}
