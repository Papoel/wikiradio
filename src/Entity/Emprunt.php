<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\EmpruntRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use DateTimeImmutable;

#[ORM\Entity(repositoryClass: EmpruntRepository::class)]
#[ORM\Table(name: 'emprunts')]
class Emprunt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    // @phpstan-ignore-next-line (hydraté par Doctrine)
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'emprunts')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Boite $boite = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Campagne $campagne = null;

    #[ORM\ManyToOne(inversedBy: 'emprunts')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Lot $lot = null;

    #[ORM\Column(length: 120)]
    private string $emprunteur = '';

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $entreprise = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $emprunteurEmail = null;

    #[ORM\Column]
    private DateTimeImmutable $dateSortie;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private DateTimeImmutable $dateRetourPrevue;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $dateRetourEffective = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $commentaire = null;

    #[ORM\ManyToOne]
    private ?User $createdBy = null;

    public function __construct()
    {
        $this->dateSortie = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBoite(): Boite
    {
        assert($this->boite !== null);

        return $this->boite;
    }

    public function setBoite(?Boite $boite): static
    {
        $this->boite = $boite;

        return $this;
    }

    public function getCampagne(): ?Campagne
    {
        return $this->campagne;
    }

    public function setCampagne(?Campagne $campagne): static
    {
        $this->campagne = $campagne;

        return $this;
    }

    public function getEmprunteur(): string
    {
        return $this->emprunteur;
    }

    public function setEmprunteur(string $emprunteur): static
    {
        $this->emprunteur = $emprunteur;

        return $this;
    }

    public function getEntreprise(): ?string
    {
        return $this->entreprise;
    }

    public function setEntreprise(?string $entreprise): static
    {
        $this->entreprise = $entreprise;

        return $this;
    }

    public function getEmprunteurEmail(): ?string
    {
        return $this->emprunteurEmail;
    }

    public function setEmprunteurEmail(?string $emprunteurEmail): static
    {
        $this->emprunteurEmail = $emprunteurEmail;

        return $this;
    }

    public function getDateSortie(): DateTimeImmutable
    {
        return $this->dateSortie;
    }

    public function setDateSortie(DateTimeImmutable $dateSortie): static
    {
        $this->dateSortie = $dateSortie;

        return $this;
    }

    public function getDateRetourPrevue(): DateTimeImmutable
    {
        return $this->dateRetourPrevue;
    }

    public function setDateRetourPrevue(DateTimeImmutable $dateRetourPrevue): static
    {
        $this->dateRetourPrevue = $dateRetourPrevue;

        return $this;
    }

    public function getDateRetourEffective(): ?DateTimeImmutable
    {
        return $this->dateRetourEffective;
    }

    public function setDateRetourEffective(?DateTimeImmutable $dateRetourEffective): static
    {
        $this->dateRetourEffective = $dateRetourEffective;

        return $this;
    }

    public function getCommentaire(): ?string
    {
        return $this->commentaire;
    }

    public function setCommentaire(?string $commentaire): static
    {
        $this->commentaire = $commentaire;

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function isRetourne(): bool
    {
        return $this->dateRetourEffective !== null;
    }

    public function isEnRetard(): bool
    {
        return !$this->isRetourne() && $this->dateRetourPrevue < new DateTimeImmutable('today');
    }

    public function getStatutLabel(): string
    {
        if ($this->isRetourne()) {
            return 'Retourné';
        }

        return $this->isEnRetard() ? 'En retard' : 'En cours';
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
