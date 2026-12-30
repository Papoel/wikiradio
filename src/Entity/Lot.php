<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\LotRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use DateTimeImmutable;

/**
 * Périmètre d'une entreprise dans une campagne (marché identifié dans la LAE).
 */
#[ORM\Entity(repositoryClass: LotRepository::class)]
#[ORM\Table(name: 'lots')]
class Lot
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    // @phpstan-ignore-next-line (hydraté par Doctrine)
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lots')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Campagne $campagne = null;

    #[ORM\Column(length: 180)]
    private string $entreprise = '';

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $responsableNom = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $responsableEmail = null;

    /**
     * Compte applicatif du responsable, résolu depuis responsableEmail
     * quand celui-ci correspond à un utilisateur. Le texte libre reste la
     * source pour les mails et le PDF (le responsable peut n'avoir pas de
     * compte) ; la FK fiabilise le contrôle d'accès (gereLot).
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $responsable = null;

    // Nullable pour les lots repris de campagnes sans date de fin.
    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?DateTimeImmutable $dateRetourPrevue = null;

    /** @var Collection<int, CampagneSoudure> */
    #[ORM\OneToMany(targetEntity: CampagneSoudure::class, mappedBy: 'lot')]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $soudures;

    /** @var Collection<int, Emprunt> */
    #[ORM\OneToMany(targetEntity: Emprunt::class, mappedBy: 'lot')]
    private Collection $emprunts;

    /** @var Collection<int, Relance> */
    #[ORM\OneToMany(targetEntity: Relance::class, mappedBy: 'lot')]
    #[ORM\OrderBy(['sentAt' => 'DESC'])]
    private Collection $relances;

    public function __construct()
    {
        $this->relances = new ArrayCollection();
        $this->soudures = new ArrayCollection();
        $this->emprunts = new ArrayCollection();
    }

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

    public function getEntreprise(): string
    {
        return $this->entreprise;
    }

    public function setEntreprise(string $entreprise): static
    {
        $this->entreprise = $entreprise;

        return $this;
    }

    public function getResponsableNom(): ?string
    {
        return $this->responsableNom;
    }

    public function setResponsableNom(?string $responsableNom): static
    {
        $this->responsableNom = $responsableNom;

        return $this;
    }

    public function getResponsableEmail(): ?string
    {
        return $this->responsableEmail;
    }

    public function setResponsableEmail(?string $responsableEmail): static
    {
        $this->responsableEmail = $responsableEmail;

        return $this;
    }

    public function getResponsable(): ?User
    {
        return $this->responsable;
    }

    public function setResponsable(?User $responsable): static
    {
        $this->responsable = $responsable;

        return $this;
    }

    public function getDateRetourPrevue(): ?DateTimeImmutable
    {
        return $this->dateRetourPrevue;
    }

    public function setDateRetourPrevue(?DateTimeImmutable $dateRetourPrevue): static
    {
        $this->dateRetourPrevue = $dateRetourPrevue;

        return $this;
    }

    public function isEchu(): bool
    {
        return $this->dateRetourPrevue !== null && $this->dateRetourPrevue < new DateTimeImmutable('today');
    }

    /** @return Collection<int, CampagneSoudure> */
    public function getSoudures(): Collection
    {
        return $this->soudures;
    }

    /**
     * Date du dernier retour de la boîte pour ce lot, null si elle n'a pas été rendue.
     */
    public function getDernierRetour(Boite $boite): ?DateTimeImmutable
    {
        $retours = [];
        foreach ($this->emprunts as $emprunt) {
            if ($emprunt->getBoite() === $boite && $emprunt->isRetourne()) {
                $retours[] = $emprunt->getDateRetourEffective();
            }
        }

        return $retours === [] ? null : max($retours);
    }

    /** @return Collection<int, Relance> */
    public function getRelances(): Collection
    {
        return $this->relances;
    }

    /** @return string[] */
    public function getNumerosBoites(): array
    {
        $numeros = [];
        foreach ($this->soudures as $soudure) {
            $numeros[] = trim((string) $soudure->getRadiogramme()->getBoite());
        }

        return array_values(array_unique(array_filter($numeros, static fn (string $numero): bool => $numero !== '')));
    }

    /** @return Collection<int, Emprunt> */
    public function getEmprunts(): Collection
    {
        return $this->emprunts;
    }

    /** @return list<Emprunt> */
    public function getEmpruntsEnCours(): array
    {
        return array_values($this->emprunts->filter(static fn (Emprunt $e): bool => !$e->isRetourne())->toArray());
    }

    /** @return list<Emprunt> */
    public function getEmpruntsEnRetard(): array
    {
        return array_values(array_filter($this->getEmpruntsEnCours(), static fn (Emprunt $e): bool => $e->isEnRetard()));
    }
}
