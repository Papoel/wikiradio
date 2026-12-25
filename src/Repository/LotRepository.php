<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Boite;
use App\Entity\Lot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Lot>
 */
class LotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Lot::class);
    }

    /**
     * Lots dont au moins une soudure est rangée dans la boîte.
     *
     * @return Lot[]
     */
    public function findForBoite(Boite $boite): array
    {
        return $this->createQueryBuilder('l')
            ->distinct()
            ->join('l.campagne', 'c')
            ->join('l.soudures', 's')
            ->join('s.radiogramme', 'r')
            ->where('r.boite = :numero')
            ->andWhere('c.site = :site')
            ->setParameter('numero', $boite->getNumero())
            ->setParameter('site', $boite->getSite())
            ->orderBy('l.dateRetourPrevue', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
