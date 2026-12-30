<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Relance;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Relance>
 */
class RelanceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Relance::class);
    }

    /**
     * Relances dont la liste des destinataires contient cet e-mail.
     *
     * @return Relance[]
     */
    public function findForDestinataire(string $email): array
    {
        /** @var list<Relance> $resultat */
        $resultat = $this->createQueryBuilder('r')
            ->where('LOWER(r.destinataires) LIKE :email')
            ->setParameter('email', '%' . mb_strtolower($email) . '%')
            ->orderBy('r.sentAt', 'DESC')
            ->setMaxResults(50)
            ->getQuery()
            ->getResult();

        return $resultat;
    }
}
