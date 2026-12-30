<?php

declare(strict_types=1);

namespace App\Dto;

use DateTimeImmutable;
use Symfony\Component\HttpFoundation\Request;

/**
 * Données du formulaire de lot (création et édition).
 * `responsableCompte` est l'identifiant du compte choisi dans la liste
 * déroulante ; nom et e-mail servent à la saisie manuelle.
 */
final readonly class LotInput
{
    public function __construct(
        public string $entreprise = '',
        public ?int $responsableCompte = null,
        public ?string $responsableNom = null,
        public ?string $responsableEmail = null,
        public ?DateTimeImmutable $dateRetourPrevue = null,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $compte = trim($request->request->getString('responsable_compte'));
        $date = trim($request->request->getString('date_retour_prevue'));

        return new self(
            entreprise: trim($request->request->getString('entreprise')),
            responsableCompte: $compte !== '' ? (int) $compte : null,
            responsableNom: trim($request->request->getString('responsable_nom')) ?: null,
            responsableEmail: trim($request->request->getString('responsable_email')) ?: null,
            dateRetourPrevue: $date !== '' ? new DateTimeImmutable($date) : null,
        );
    }
}
