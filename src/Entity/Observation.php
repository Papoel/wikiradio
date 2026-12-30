<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ObservationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use DateTimeImmutable;

/**
 * Signalement déposé sur une boîte (soudure manquante, écart constaté...)
 * par un responsable ou un utilisateur ; un admin de site le traite.
 */
#[ORM\Entity(repositoryClass: ObservationRepository::class)]
#[ORM\Table(name: 'observations')]
class Observation
{
    public const string STATUT_EN_ATTENTE = 'en_attente';
    public const string STATUT_TRAITEE = 'traitee';

    public const array STATUT_LABELS = [
        self::STATUT_EN_ATTENTE => 'En attente',
        self::STATUT_TRAITEE => 'Traitée',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    // @phpstan-ignore-next-line (hydraté par Doctrine)
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Boite::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Boite $boite = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $auteur = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $texte = '';

    #[ORM\Column(length: 20)]
    private string $statut = self::STATUT_EN_ATTENTE;

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $traiteeLe = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?User $traiteePar = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $reponse = null;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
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

    public function getAuteur(): ?User
    {
        return $this->auteur;
    }

    public function setAuteur(?User $auteur): static
    {
        $this->auteur = $auteur;

        return $this;
    }

    public function getTexte(): string
    {
        return $this->texte;
    }

    public function setTexte(string $texte): static
    {
        $this->texte = $texte;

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

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getTraiteeLe(): ?DateTimeImmutable
    {
        return $this->traiteeLe;
    }

    public function getTraiteePar(): ?User
    {
        return $this->traiteePar;
    }

    public function isEnAttente(): bool
    {
        return $this->statut === self::STATUT_EN_ATTENTE;
    }

    public function getReponse(): ?string
    {
        return $this->reponse;
    }

    public function marquerTraitee(User $par, ?string $reponse = null): static
    {
        $this->statut = self::STATUT_TRAITEE;
        $this->traiteeLe = new DateTimeImmutable();
        $this->traiteePar = $par;
        $this->reponse = $reponse !== null && trim($reponse) !== '' ? trim($reponse) : null;

        return $this;
    }

    public function remettreEnAttente(): static
    {
        $this->statut = self::STATUT_EN_ATTENTE;
        $this->traiteeLe = null;
        $this->traiteePar = null;
        $this->reponse = null;

        return $this;
    }
}
