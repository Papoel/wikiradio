<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CampagneSoudureRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CampagneSoudureRepository::class)]
#[ORM\Table(name: 'campagnes_soudures')]
#[ORM\UniqueConstraint(name: 'UNIQ_CAMPAGNE_RADIOGRAMME', columns: ['campagne_id', 'radiogramme_id'])]
class CampagneSoudure
{
    public const string STATUT_A_TIRER = 'a_tirer';
    public const string STATUT_TIRE = 'tire';

    public const array STATUT_LABELS = [
        self::STATUT_A_TIRER => 'À tirer',
        self::STATUT_TIRE => 'Tiré',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    // @phpstan-ignore-next-line (hydraté par Doctrine)
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'soudures')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Campagne $campagne = null;

    #[ORM\ManyToOne(inversedBy: 'soudures')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Lot $lot = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Radiogramme $radiogramme = null;

    #[ORM\Column]
    private int $position = 0;

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_A_TIRER;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCampagne(): Campagne
    {
        assert($this->campagne !== null);

        return $this->campagne;
    }

    public function setCampagne(?Campagne $campagne): static
    {
        $this->campagne = $campagne;

        return $this;
    }

    public function getRadiogramme(): Radiogramme
    {
        assert($this->radiogramme !== null);

        return $this->radiogramme;
    }

    public function setRadiogramme(?Radiogramme $radiogramme): static
    {
        $this->radiogramme = $radiogramme;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getStatutLabel(): string
    {
        return self::STATUT_LABELS[$this->statut] ?? $this->statut;
    }

    public function getLot(): ?Lot
    {
        return $this->lot;
    }

    public function setLot(?Lot $lot): static
    {
        $this->lot = $lot;

        return $this;
    }
}
