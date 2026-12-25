<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CampagneSoudure;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CampagneSoudure>
 */
class CampagneSoudureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CampagneSoudure::class);
    }
}
