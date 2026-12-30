<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Lot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\User;
use Doctrine\DBAL\ParameterType;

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
     * Tous les lots des campagnes d'un site (ex. pour choisir le lot à la
     * sortie d'une boîte).
     *
     * @return Lot[]
     */
    public function findForSite(string $site): array
    {
        /** @var list<Lot> */
        return $this->createQueryBuilder('l')
            ->join('l.campagne', 'c')
            ->where('c.site = :site')
            ->setParameter('site', $site)
            ->orderBy('c.nom', 'ASC')
            ->addOrderBy('l.entreprise', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Lots dont l'utilisateur est le responsable : FK responsable quand
     * elle est renseignée, e-mail du lot en repli (lots non résolus).
     *
     * @return Lot[]
     */
    public function findForResponsable(User $user): array
    {
        /** @var list<Lot> */
        return $this->createQueryBuilder('l')
            ->join('l.campagne', 'c')
            ->where('l.responsable = :user')
            ->orWhere('l.responsable IS NULL AND LOWER(l.responsableEmail) = :email')
            ->setParameter('user', $user->getId(), ParameterType::INTEGER)
            ->setParameter('email', mb_strtolower($user->getEmail()))
            ->orderBy('c.nom', 'ASC')
            ->addOrderBy('l.entreprise', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Lots pointant vers cet e-mail de responsable sans compte lié
     * (rattachés quand le compte est créé).
     *
     * @return Lot[]
     */
    public function findNonResolusPourEmail(string $email): array
    {
        /** @var list<Lot> */
        return $this->createQueryBuilder('l')
            ->where('l.responsable IS NULL AND LOWER(l.responsableEmail) = :email')
            ->setParameter('email', mb_strtolower($email))
            ->getQuery()
            ->getResult();
    }

    /**
     * Entreprises déjà saisies sur des lots, pour la liste de
     * suggestions du formulaire (dédupliquée sans tenir compte
     * de la casse, la première écriture est conservée).
     *
     * @return list<string>
     */
    public function entreprises(): array
    {
        /** @var list<string> $entreprises */
        $entreprises = $this->createQueryBuilder('l')
            ->select('DISTINCT l.entreprise')
            ->orderBy('l.entreprise', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();

        $vues = [];
        return array_values(array_filter($entreprises, static function (string $e) use (&$vues): bool {
            $cle = mb_strtoupper($e);
            if (isset($vues[$cle])) {
                return false;
            }
            $vues[$cle] = true;

            return true;
        }));
    }

    /**
     * Responsables déjà saisis sur des lots, groupés par entreprise
     * (clé en majuscules) pour le formulaire de lot : nom, e-mail et
     * compte lié éventuel. Un même e-mail n'apparaît qu'une fois par
     * entreprise, la fiche avec compte lié est préférée.
     *
     * @return array<string, list<array{nom: ?string, email: string, compte: ?int}>>
     */
    public function responsablesParEntreprise(): array
    {
        /** @var list<array{entreprise: string, nom: ?string, email: string, compte: ?int}> $rows */
        $rows = $this->createQueryBuilder('l')
            ->select('l.entreprise', 'l.responsableNom AS nom', 'l.responsableEmail AS email', 'IDENTITY(l.responsable) AS compte')
            ->where("l.responsableEmail IS NOT NULL AND l.responsableEmail != ''")
            ->orderBy('l.id', 'DESC')
            ->getQuery()
            ->getArrayResult();

        $groupes = [];
        foreach ($rows as $r) {
            $cleEntreprise = mb_strtoupper(trim((string) $r['entreprise']));
            $cleEmail = mb_strtolower($r['email']);
            $existant = $groupes[$cleEntreprise][$cleEmail] ?? null;
            if ($existant === null || ($existant['compte'] === null && $r['compte'] !== null)) {
                $groupes[$cleEntreprise][$cleEmail] = [
                    'nom' => $r['nom'] !== null && $r['nom'] !== '' ? $r['nom'] : null,
                    'email' => $r['email'],
                    'compte' => $r['compte'] !== null ? (int) $r['compte'] : null,
                ];
            }
        }

        foreach ($groupes as $cle => $contacts) {
            usort($contacts, static fn ($contactA, $contactB) => ($contactA['nom'] ?? $contactA['email']) <=> ($contactB['nom'] ?? $contactB['email']));
            $groupes[$cle] = $contacts;
        }

        return $groupes;
    }
}
