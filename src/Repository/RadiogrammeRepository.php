<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Radiogramme;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;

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
     * @param list<string>|null $sites sites autorisés, null = tous
     *
     * @return array{items: list<Radiogramme>, total: int, page: int, pages: int}
     */
    public function search(array $criteria, int $page = 1, ?array $sites = null): array
    {
        $qb = $this->buildSearchQuery($criteria, $sites);
        $qb->orderBy('r.tranche', 'ASC')
            ->addOrderBy('r.systeme', 'ASC')
            ->addOrderBy('r.repere', 'ASC')
            ->addOrderBy('r.id', 'ASC')
            ->setFirstResult(($page - 1) * self::PER_PAGE)
            ->setMaxResults(self::PER_PAGE);

        $paginator = new Paginator($qb->getQuery());
        $total = count($paginator);

        /** @var list<Radiogramme> $items */
        $items = iterator_to_array($paginator);

        return [
            'items' => $items,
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
    /**
     * @param array<string, string> $criteria
     * @param list<string>|null     $sites
     */
    public function countByCriteria(array $criteria, ?array $sites = null): int
    {
        $total = $this->buildSearchQuery($criteria, $sites)
            ->select('COUNT(r.id)')
            ->getQuery()
            ->getSingleScalarResult();

        return is_numeric($total) ? (int) $total : 0;
    }

    /**
     * Valeurs distinctes pour alimenter les listes déroulantes des filtres.
     *
     * @param list<string>|null $sites sites autorisés, null = tous
     *
     * @return array{tranches: list<int>, systemes: list<string>, sites: list<string>, visites: list<string>, annees: list<string>}
     */
    public function getFilterOptions(?array $sites = null): array
    {
        $scalar = function (string $field) use ($sites): array {
            $qb = $this->createQueryBuilder('r')
                ->select('DISTINCT r.' . $field)
                ->where('r.' . $field . ' IS NOT NULL')
                ->orderBy('r.' . $field, 'ASC');
            $this->limiterSites($qb, $sites);

            /** @var list<array<string, mixed>> $lignes */
            $lignes = $qb->getQuery()->getArrayResult();

            return array_map(
                static fn (array $row): string => is_scalar($valeur = current($row)) ? (string) $valeur : '',
                $lignes
            );
        };

        $annees = [];
        if ($sites !== []) {
            $sql = 'SELECT DISTINCT YEAR(date) AS y FROM radiogrammes WHERE date IS NOT NULL';
            if ($sites !== null) {
                $sql .= ' AND site IN (' . implode(',', array_fill(0, count($sites), '?')) . ')';
            }
            $annees = array_map(
                static fn (mixed $valeur): string => is_scalar($valeur) ? (string) $valeur : '',
                $this->getEntityManager()->getConnection()
                    ->executeQuery($sql . ' ORDER BY y DESC', $sites ?? [])
                    ->fetchFirstColumn()
            );
        }

        return [
            'tranches' => array_map(static fn (string $valeur): int => (int) $valeur, $scalar('tranche')),
            'systemes' => $scalar('systeme'),
            'sites' => $scalar('site'),
            'visites' => $scalar('visite'),
            'annees' => $annees,
        ];
    }

    /**
     * @param array<string, string> $criteria
     * @param list<string>|null      $sites    sites autorisés, null = tous
     */
    private function buildSearchQuery(array $criteria, ?array $sites = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('r');
        $this->limiterSites($qb, $sites);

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
                ->setParameter('anneeDebut', new DateTimeImmutable("$year-01-01"), Types::DATETIME_IMMUTABLE)
                ->setParameter('anneeFin', new DateTimeImmutable(($year + 1) . '-01-01'), Types::DATETIME_IMMUTABLE);
        }

        return $qb;
    }

    /**
     * Restreint la requête aux sites autorisés : null = aucune restriction,
     * liste vide = aucun site donc aucun résultat.
     *
     * @param list<string>|null $sites
     */
    private function limiterSites(QueryBuilder $qb, ?array $sites): void
    {
        if ($sites === null) {
            return;
        }
        if ($sites === []) {
            $qb->andWhere('1 = 0');
            return;
        }
        $qb->andWhere('r.site IN (:sitesScope)')->setParameter('sitesScope', $sites);
    }
}
