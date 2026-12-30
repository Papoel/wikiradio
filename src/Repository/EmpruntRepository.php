<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Emprunt;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Doctrine\DBAL\ParameterType;

/**
 * @extends ServiceEntityRepository<Emprunt>
 */
class EmpruntRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Emprunt::class);
    }

    /**
     * Emprunts non retournés dont la date de retour prévue est dépassée.
     *
     * @param list<string>|null $sites sites autorisés, null = tous
     * @param User|null $responsable élargit aux emprunts de ses lots, hors périmètre
     *
     * @return Emprunt[]
     */
    public function findEnRetard(?array $sites = null, ?User $responsable = null): array
    {
        $qb = $this->createQueryBuilder('e')
            ->where('e.dateRetourEffective IS NULL')
            ->andWhere('e.dateRetourPrevue < :today')
            ->setParameter('today', new DateTimeImmutable('today'), Types::DATETIME_IMMUTABLE)
            ->orderBy('e.dateRetourPrevue', 'ASC');
        $this->limiterSites($qb, $sites, $responsable);

        /** @var list<Emprunt> $resultat */
        $resultat = $qb->getQuery()
            ->getResult();

        return $resultat;
    }

    /**
     * @param list<string>|null $sites sites autorisés, null = tous
     * @param User|null $responsable élargit aux emprunts de ses lots, hors périmètre
     *
     * @return Emprunt[]
     */
    public function findEnCours(?array $sites = null, ?User $responsable = null): array
    {
        $qb = $this->createQueryBuilder('e')
            ->where('e.dateRetourEffective IS NULL')
            ->orderBy('e.dateRetourPrevue', 'ASC');
        $this->limiterSites($qb, $sites, $responsable);

        /** @var list<Emprunt> $resultat */
        $resultat = $qb->getQuery()
            ->getResult();

        return $resultat;
    }

    /**
     * Le site d'un emprunt est celui de sa boîte, ou de la campagne de son lot.
     * Pour un responsable, les emprunts de ses lots s'ajoutent au périmètre.
     *
     * @param list<string>|null $sites
     */
    private function limiterSites(QueryBuilder $qb, ?array $sites, ?User $responsable = null): void
    {
        if ($sites === null) {
            return;
        }
        $qb->leftJoin('e.boite', 'b')->leftJoin('e.campagne', 'c');

        $conditions = [];
        if ($sites !== []) {
            $conditions[] = '(b.site IN (:sitesScope) OR c.site IN (:sitesScope))';
            $qb->setParameter('sitesScope', $sites);
        }
        if ($responsable !== null) {
            $conditions[] = '(l.responsable = :responsable OR (l.responsable IS NULL AND LOWER(l.responsableEmail) = :responsableEmail))';
            $qb->leftJoin('e.lot', 'l')
                ->setParameter('responsable', $responsable->getId(), ParameterType::INTEGER)
                ->setParameter('responsableEmail', mb_strtolower($responsable->getEmail()));
        }
        $qb->andWhere($conditions === [] ? '1 = 0' : '(' . implode(' OR ', $conditions) . ')');
    }
}
