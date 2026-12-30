<?php

declare(strict_types=1);

namespace App\Services;

use App\Dto\SortieData;
use App\Entity\Boite;
use App\Entity\Emprunt;
use App\Entity\Lot;
use App\Entity\User;
use DateTimeImmutable;
use Symfony\Component\Security\Core\User\UserInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Sorties et retours de boîtes : création et clôture des emprunts,
 * bascule du statut de la boîte et écriture du journal des mouvements.
 * Aucune méthode ne fait de flush : l'appelant groupe l'écriture.
 */
final class EmpruntService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AuditLogger $audit,
    ) {
    }

    /**
     * Crée l'emprunt et passe la boîte en statut « Sortie ».
     * Renvoie null quand la boîte est déjà sortie.
     */
    public function sortir(Boite $boite, SortieData $sortie, ?UserInterface $auteur): ?Emprunt
    {
        if ($boite->getStatut() === Boite::STATUT_SORTIE) {
            return null;
        }

        $emprunt = (new Emprunt())
            ->setBoite($boite)
            ->setLot($sortie->lot)
            ->setCampagne($sortie->lot?->getCampagne() ?? $sortie->campagne)
            ->setEmprunteur($sortie->emprunteur)
            ->setEntreprise($sortie->entreprise)
            ->setEmprunteurEmail($sortie->emprunteurEmail)
            ->setDateRetourPrevue($sortie->dateRetourPrevue)
            ->setCommentaire($sortie->commentaire)
            ->setCreatedBy($auteur instanceof User ? $auteur : null);
        if ($sortie->dateSortie !== null) {
            $emprunt->setDateSortie($sortie->dateSortie);
        }

        $boite->setStatut(Boite::STATUT_SORTIE);
        $this->entityManager->persist($emprunt);

        $details = ['retour_prevu' => $sortie->dateRetourPrevue->format('Y-m-d')];
        if ($emprunt->getCampagne() !== null) {
            $details['campagne'] = $emprunt->getCampagne()->getNom();
        }
        if ($sortie->lot !== null) {
            $details['lot'] = $sortie->lot->getEntreprise();
        }
        $this->audit->log(
            'emprunt_sortie',
            "Boîte {$boite->getNumero()} sortie pour {$sortie->emprunteur}" . ($sortie->entreprise !== null && $sortie->entreprise !== '' ? " ({$sortie->entreprise})" : ''),
            $boite,
            $details
        );

        return $emprunt;
    }

    /**
     * Clôture l'emprunt en cours et remet la boîte « Disponible ».
     * Renvoie null quand la boîte n'a pas d'emprunt en cours.
     */
    public function retourner(Boite $boite, DateTimeImmutable $date): ?Emprunt
    {
        $emprunt = $boite->getEmpruntEnCours();
        if ($emprunt === null) {
            return null;
        }

        $emprunt->setDateRetourEffective($date);
        $boite->setStatut(Boite::STATUT_DISPONIBLE);

        $campagne = $emprunt->getCampagne();
        $details = $campagne !== null ? ['campagne' => $campagne->getNom()] : [];
        if ($emprunt->getLot() !== null) {
            $details['lot'] = $emprunt->getLot()->getEntreprise();
        }
        $this->audit->log(
            'emprunt_retour',
            "Boîte {$boite->getNumero()} retournée par {$emprunt->getEmprunteur()}"
                . ($campagne !== null ? " (campagne « {$campagne->getNom()} »)" : ''),
            $boite,
            $details !== [] ? $details : null
        );

        return $emprunt;
    }

    /**
     * Retours en masse pour un lot : les boîtes sans emprunt en cours, ou
     * détenues par un autre lot, sont ignorées.
     *
     * @param iterable<Boite> $boites
     *
     * @return array{retournees: int, dejaRendues: list<string>, autresLots: int}
     */
    public function retournerSelection(iterable $boites, Lot $lot, DateTimeImmutable $dateRetour): array
    {
        $resultat = ['retournees' => 0, 'dejaRendues' => [], 'autresLots' => 0];
        foreach ($boites as $boite) {
            $emprunt = $boite->getEmpruntEnCours();
            if ($emprunt === null) {
                $resultat['dejaRendues'][] = $boite->getNumero();
                continue;
            }
            // La boîte est partagée et c'est une autre entreprise qui la détient.
            if ($emprunt->getLot() !== null && $emprunt->getLot() !== $lot) {
                ++$resultat['autresLots'];
                continue;
            }
            if ($this->retourner($boite, $dateRetour) !== null) {
                ++$resultat['retournees'];
            }
        }

        return $resultat;
    }
}
