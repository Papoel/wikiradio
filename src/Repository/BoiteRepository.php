<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Boite;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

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
     * @return array{items: list<Boite>, total: int, page: int, pages: int}
     */
    public function search(array $criteria, int $page = 1): array
    {
        $qb = $this->createQueryBuilder('b')->orderBy('b.numero', 'ASC');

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

        return [
            'items' => iterator_to_array($paginator),
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ];
    }

    /**
     * @return string[]
     */
    public function findDistinctSites(): array
    {
        return array_map(
            'strval',
            $this->getEntityManager()->getConnection()
                ->executeQuery('SELECT DISTINCT site FROM boites ORDER BY site')
                ->fetchFirstColumn()
        );
    }

    public function countByStatut(string $statut): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->where('b.statut = :statut')
            ->setParameter('statut', $statut)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Boîtes du registre qui contiennent les soudures données
     * (liaison logique radiogramme.boite et boites.numero).
     *
     * @param iterable<\App\Entity\CampagneSoudure> $soudures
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
     * @param iterable<\App\Entity\CampagneSoudure> $soudures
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
    public function findForLot(\App\Entity\Lot $lot): array
    {
        $boites = [];
        foreach ($this->findForSoudures($lot->getCampagne()->getSite(), $lot->getSoudures()) as $boite) {
            $boites[$boite->getId()] = $boite;
        }
        foreach ($lot->getEmpruntsEnCours() as $emprunt) {
            $boites[$emprunt->getBoite()->getId()] = $emprunt->getBoite();
        }

        return array_values($boites);
    }
}
