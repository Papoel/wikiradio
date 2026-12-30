<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\Campagne;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\Request;

/**
 * Données du formulaire de campagne (création et édition).
 */
final readonly class CampagneInput
{
    public function __construct(
        public string $nom = '',
        public string $site = '',
        public ?DateTimeImmutable $dateDebut = null,
        public ?DateTimeImmutable $dateFin = null,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $toDate = static fn (string $valeur): ?DateTimeImmutable => trim($valeur) !== '' ? new DateTimeImmutable(trim($valeur)) : null;

        return new self(
            nom: trim($request->request->getString('nom')),
            site: trim($request->request->getString('site')),
            dateDebut: $toDate($request->request->getString('date_debut')),
            dateFin: $toDate($request->request->getString('date_fin')),
        );
    }

    public function isComplet(): bool
    {
        return $this->nom !== '' && $this->site !== '';
    }

    public function appliquer(Campagne $campagne): void
    {
        $campagne
            ->setNom($this->nom)
            ->setSite($this->site)
            ->setDateDebut($this->dateDebut)
            ->setDateFin($this->dateFin);
    }
}
