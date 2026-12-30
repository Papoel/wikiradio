<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CampagneRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use DateTimeImmutable;

#[ORM\Entity(repositoryClass: CampagneRepository::class)]
#[ORM\Table(name: 'campagnes')]
class Campagne
{
    public const string STATUT_BROUILLON = 'brouillon';
    public const string STATUT_EN_COURS = 'en_cours';
    public const string STATUT_TERMINEE = 'terminee';

    public const array STATUTS = [
        self::STATUT_BROUILLON,
        self::STATUT_EN_COURS,
        self::STATUT_TERMINEE,
    ];

    public const array STATUT_LABELS = [
        self::STATUT_BROUILLON => 'Brouillon',
        self::STATUT_EN_COURS => 'En cours',
        self::STATUT_TERMINEE => 'Terminée',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    // @phpstan-ignore-next-line (hydraté par Doctrine)
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    private string $nom = '';

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    private string $site = '';

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_BROUILLON;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $dateDebut = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $dateFin = null;

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $createdBy = null;

    /**
     * @var Collection<int, CampagneSoudure>
     */
    #[ORM\OneToMany(targetEntity: CampagneSoudure::class, mappedBy: 'campagne', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $soudures;

    /** @var Collection<int, Lot> */
    #[ORM\OneToMany(targetEntity: Lot::class, mappedBy: 'campagne', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['dateRetourPrevue' => 'ASC', 'entreprise' => 'ASC'])]
    private Collection $lots;

    public function __construct()
    {
        $this->soudures = new ArrayCollection();
        $this->lots = new ArrayCollection();
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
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

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDateDebut(): ?DateTimeImmutable
    {
        return $this->dateDebut;
    }

    public function setDateDebut(?DateTimeImmutable $dateDebut): static
    {
        $this->dateDebut = $dateDebut;

        return $this;
    }

    public function getDateFin(): ?DateTimeImmutable
    {
        return $this->dateFin;
    }

    public function setDateFin(?DateTimeImmutable $dateFin): static
    {
        $this->dateFin = $dateFin;

        return $this;
    }

    /**
     * La fin de campagne est passée : tous les emprunts devraient être retournés.
     */
    public function isEchue(): bool
    {
        return $this->dateFin !== null && $this->dateFin < new DateTimeImmutable('today');
    }

    public function getStatutLabel(): string
    {
        return self::STATUT_LABELS[$this->statut] ?? $this->statut;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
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

    /**
     * @return Collection<int, CampagneSoudure>
     */
    public function getSoudures(): Collection
    {
        return $this->soudures;
    }

    public function getSouduresCount(): int
    {
        return $this->soudures->count();
    }

    public function addSoudure(CampagneSoudure $soudure): static
    {
        if (!$this->soudures->contains($soudure)) {
            $this->soudures->add($soudure);
            $soudure->setCampagne($this);
        }

        return $this;
    }

    public function removeSoudure(CampagneSoudure $soudure): static
    {
        if ($this->soudures->removeElement($soudure)) {
            if ($soudure->getCampagne() === $this) {
                $soudure->setCampagne(null);
            }
        }

        return $this;
    }

    public function getNextPosition(): int
    {
        $max = 0;
        foreach ($this->soudures as $soudure) {
            $max = max($max, $soudure->getPosition());
        }

        return $max + 1;
    }

    /** @return Collection<int, Lot> */
    public function getLots(): Collection
    {
        return $this->lots;
    }

    public function addLot(Lot $lot): static
    {
        if (!$this->lots->contains($lot)) {
            $this->lots->add($lot);
            $lot->setCampagne($this);
        }

        return $this;
    }

    public function getSouduresSansLotCount(): int
    {
        return $this->soudures->filter(static fn (CampagneSoudure $soudure): bool => $soudure->getLot() === null)->count();
    }

    /**
     * Boîtes demandées par plusieurs lots : les entreprises devront se les partager.
     *
     * @return array<string, string[]> numéro de boîte => entreprises
     */
    public function getBoitesPartagees(): array
    {
        $parBoite = [];
        foreach ($this->lots as $lot) {
            foreach ($lot->getNumerosBoites() as $numero) {
                $parBoite[$numero][] = $lot->getEntreprise();
            }
        }

        return array_filter($parBoite, static fn (array $entreprises): bool => \count($entreprises) > 1);
    }
}
