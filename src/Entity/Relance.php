<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\RelanceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use DateTimeImmutable;

/**
 * E-mail de relance envoyé. Il porte sur un lot, ou sur un emprunt fait hors lot.
 */
#[ORM\Entity(repositoryClass: RelanceRepository::class)]
#[ORM\Table(name: 'relances')]
class Relance
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    // @phpstan-ignore-next-line (hydraté par Doctrine)
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'relances')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Lot $lot = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?Emprunt $emprunt = null;

    #[ORM\Column]
    private DateTimeImmutable $sentAt;

    public function __construct(
        // Date de retour visée : si elle change, le calendrier de relance repart.
        #[ORM\Column(type: Types::DATE_IMMUTABLE)]
        private DateTimeImmutable $echeance,
        #[ORM\Column(length: 20)]
        private string $etape,
        #[ORM\Column(length: 255)]
        private string $sujet,
        #[ORM\Column(length: 400)]
        private string $destinataires,
        #[ORM\Column]
        private bool $automatique,
    ) {
        $this->sentAt = new DateTimeImmutable();
    }

    public function setLot(?Lot $lot): static
    {
        $this->lot = $lot;

        return $this;
    }

    public function setEmprunt(?Emprunt $emprunt): static
    {
        $this->emprunt = $emprunt;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLot(): ?Lot
    {
        return $this->lot;
    }

    public function getEmprunt(): ?Emprunt
    {
        return $this->emprunt;
    }

    public function getSentAt(): DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function getEcheance(): DateTimeImmutable
    {
        return $this->echeance;
    }

    public function getEtape(): string
    {
        return $this->etape;
    }

    public function getSujet(): string
    {
        return $this->sujet;
    }

    public function getDestinataires(): string
    {
        return $this->destinataires;
    }

    public function isAutomatique(): bool
    {
        return $this->automatique;
    }
}
