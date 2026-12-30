<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\Campagne;
use App\Entity\Lot;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\Request;

/**
 * Données d'une sortie de boîte : l'emprunt créé porte toujours
 * emprunteur, dates et rattachements issus de cette structure.
 */
final readonly class SortieData
{
    public function __construct(
        public string $emprunteur,
        public DateTimeImmutable $dateRetourPrevue,
        public ?Lot $lot = null,
        public ?Campagne $campagne = null,
        public ?string $entreprise = null,
        public ?string $emprunteurEmail = null,
        public ?string $commentaire = null,
        public ?DateTimeImmutable $dateSortie = null,
    ) {
    }

    /**
     * Sortie d'une boîte depuis le formulaire : les champs vides
     * retombent sur les valeurs du lot sélectionné.
     * Null quand emprunteur ou date de retour restent indéterminés.
     */
    public static function fromRequest(Request $request, ?Lot $lot): ?self
    {
        $champ = static function (string $cle) use ($request): ?string {
            $valeur = trim($request->request->getString($cle));

            return $valeur !== '' ? $valeur : null;
        };

        $emprunteur = $champ('emprunteur') ?? $lot?->getResponsableNom() ?? $lot?->getEntreprise();
        $saisie = $champ('date_retour_prevue');
        $retour = $saisie !== null ? new DateTimeImmutable($saisie) : $lot?->getDateRetourPrevue();
        if ($emprunteur === null || $retour === null) {
            return null;
        }

        return new self(
            emprunteur: $emprunteur,
            dateRetourPrevue: $retour,
            lot: $lot,
            entreprise: $champ('entreprise') ?? $lot?->getEntreprise(),
            emprunteurEmail: $champ('emprunteur_email') ?? $lot?->getResponsableEmail(),
            commentaire: $champ('commentaire'),
        );
    }

    /**
     * Sortie d'une boîte pour le compte d'un lot : l'emprunteur est le
     * responsable du lot et la date limite celle du lot. Null si le lot
     * n'a pas de date limite (la sortie est alors impossible).
     */
    public static function pourLot(
        Lot $lot,
        ?string $commentaire = null,
        ?DateTimeImmutable $dateSortie = null,
        ?DateTimeImmutable $dateRetourPrevue = null,
    ): ?self {
        $retour = $dateRetourPrevue ?? $lot->getDateRetourPrevue();
        if ($retour === null) {
            return null;
        }

        return new self(
            emprunteur: $lot->getResponsableNom() ?? $lot->getEntreprise(),
            dateRetourPrevue: $retour,
            lot: $lot,
            campagne: $lot->getCampagne(),
            entreprise: $lot->getEntreprise(),
            emprunteurEmail: $lot->getResponsableEmail(),
            commentaire: $commentaire,
            dateSortie: $dateSortie,
        );
    }
}
