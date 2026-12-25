<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\BoiteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BoiteRepository::class)]
#[ORM\Table(name: 'boites')]
#[ORM\UniqueConstraint(name: 'UNIQ_BOITE_SITE', columns: ['site', 'numero'])]
class Boite
{
    public const string STATUT_DISPONIBLE = 'disponible';
    public const string STATUT_SORTIE = 'sortie';

    public const array STATUT_LABELS = [
        self::STATUT_DISPONIBLE => 'Disponible',
        self::STATUT_SORTIE => 'Sortie',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    private string $site = '';

    #[ORM\Column(length: 60)]
    private string $numero = '';

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $traversee = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $armoire = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $etagere = null;

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_DISPONIBLE;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /**
     * @var Collection<int, Emprunt>
     */
    #[ORM\OneToMany(targetEntity: Emprunt::class, mappedBy: 'boite')]
    #[ORM\OrderBy(['dateSortie' => 'DESC'])]
    private Collection $emprunts;

    public function __construct()
    {
        $this->emprunts = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSite(): string
    {
        return $this->site;
    }

    public function setSite(string $site): static
    {
        $this->site = $site;

        return $this;
    }

    public function getNumero(): string
    {
        return $this->numero;
    }

    public function setNumero(string $numero): static
    {
        $this->numero = $numero;

        return $this;
    }

    public function getTraversee(): ?string
    {
        return $this->traversee;
    }

    public function setTraversee(?string $traversee): static
    {
        $this->traversee = $traversee;

        return $this;
    }

    public function getArmoire(): ?string
    {
        return $this->armoire;
    }

    public function setArmoire(?string $armoire): static
    {
        $this->armoire = $armoire;

        return $this;
    }

    public function getEtagere(): ?string
    {
        return $this->etagere;
    }

    public function setEtagere(?string $etagere): static
    {
        $this->etagere = $etagere;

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

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return Collection<int, Emprunt>
     */
    public function getEmprunts(): Collection
    {
        return $this->emprunts;
    }

    public function getEmpruntEnCours(): ?Emprunt
    {
        foreach ($this->emprunts as $emprunt) {
            if (!$emprunt->isRetourne()) {
                return $emprunt;
            }
        }

        return null;
    }
}
