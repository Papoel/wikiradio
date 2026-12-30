<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Boite;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\CampagneSoudure;
use App\Entity\Lot;

/**
 * @extends ServiceEntityRepository<Boite>
 */
class BoiteRepository extends ServiceEntityRepository
{
    public const int PER_PAGE = 50;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Boite::class);
    }

    /**
     * @param array{numero?: string, site?: string, statut?: string} $criteria
     * @param list<string>|null                                     $sites    sites autorisés, null = tous
     *
     * @return array{items: list<Boite>, total: int, page: int, pages: int}
     */
    public function search(array $criteria, int $page = 1, ?array $sites = null): array
    {
        $qb = $this->createQueryBuilder('b')->orderBy('b.numero', 'ASC');
        if ($sites !== null) {
            $qb->andWhere($sites === [] ? '1 = 0' : 'b.site IN (:sitesScope)');
            if ($sites !== []) {
                $qb->setParameter('sitesScope', $sites);
            }
        }

        if (!empty($criteria['numero'])) {
            $qb->andWhere('b.numero LIKE :numero')
                ->setParameter('numero', '%' . addcslashes($criteria['numero'], '%_') . '%');
        }
        if (!empty($criteria['site'])) {
            $qb->andWhere('b.site = :site')->setParameter('site', $criteria['site']);
        }
        if (!empty($criteria['statut'])) {
            $qb->andWhere('b.statut = :statut')->setParameter('statut', $criteria['statut']);
        }

        $qb->setFirstResult(($page - 1) * self::PER_PAGE)->setMaxResults(self::PER_PAGE);
        $paginator = new Paginator($qb->getQuery());
        $total = count($paginator);

        /** @var list<Boite> $items */
        $items = iterator_to_array($paginator);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ];
    }

    /**
     * @param list<string>|null $sites sites autorisés, null = tous
     *
     * @return string[]
     */
    public function findDistinctSites(?array $sites = null): array
    {
        if ($sites === []) {
            return [];
        }
        $sql = 'SELECT DISTINCT site FROM boites';
        if ($sites !== null) {
            $placeholders = implode(',', array_fill(0, count($sites), '?'));
            $sql .= " WHERE site IN ($placeholders)";
        }
        $sql .= ' ORDER BY site';

        return array_map(
            static fn (mixed $valeur): string => is_scalar($valeur) ? (string) $valeur : '',
            $this->getEntityManager()->getConnection()
                ->executeQuery($sql, $sites ?? [])
                ->fetchFirstColumn()
        );
    }

    /**
     * @param list<string>|null $sites sites autorisés, null = tous
     */
    public function countByStatut(string $statut, ?array $sites = null): int
    {
        $qb = $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->where('b.statut = :statut')
            ->setParameter('statut', $statut);
        if ($sites !== null) {
            if ($sites === []) {
                return 0;
            }
            $qb->andWhere('b.site IN (:sitesScope)')->setParameter('sitesScope', $sites);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Boîtes du registre qui contiennent les soudures données
     * (liaison logique radiogramme.boite et boites.numero).
     *
     * @param iterable<CampagneSoudure> $soudures
     *
     * @return Boite[]
     */
    public function findForSoudures(string $site, iterable $soudures): array
    {
        $numeros = [];
        foreach ($soudures as $soudure) {
            $numero = trim((string) $soudure->getRadiogramme()->getBoite());
            if ($numero !== '') {
                $numeros[$numero] = true;
            }
        }

        if ($numeros === []) {
            return [];
        }

        // Les clés numériques deviennent des int : la colonne est une chaîne.
        return $this->findBy(
            ['site' => $site, 'numero' => array_map('strval', array_keys($numeros))],
            ['numero' => 'ASC']
        );
    }

    /**
     * Parmi les boîtes de ces soudures, celles qui sont sorties.
     *
     * @param iterable<CampagneSoudure> $soudures
     *
     * @return array<string, ?string> numéro de boîte => entreprise qui la détient
     */
    public function findSorties(string $site, iterable $soudures): array
    {
        $sorties = [];
        foreach ($this->findForSoudures($site, $soudures) as $boite) {
            if ($boite->getStatut() === Boite::STATUT_SORTIE) {
                $sorties[$boite->getNumero()] = $boite->getEmpruntEnCours()?->getEntreprise();
            }
        }

        return $sorties;
    }

    /**
     * Boîtes d'un lot, y compris celles encore sorties dont la soudure a été retirée du lot.
     *
     * @return Boite[]
     */
    public function findForLot(Lot $lot): array
    {
        $boites = [];
        foreach ($this->findForSoudures($lot->getCampagne()->getSite(), $lot->getSoudures()) as $boite) {
            $boites[(int) $boite->getId()] = $boite;
        }
        foreach ($lot->getEmpruntsEnCours() as $emprunt) {
            $boites[(int) $emprunt->getBoite()->getId()] = $emprunt->getBoite();
        }

        return array_values($boites);
    }
}
