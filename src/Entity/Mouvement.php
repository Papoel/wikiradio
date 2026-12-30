<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\MouvementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use DateTimeImmutable;

/**
 * Entrée du journal d'audit : qui a fait quoi, sur quel objet, quand.
 */
#[ORM\Entity(repositoryClass: MouvementRepository::class)]
#[ORM\Table(name: 'mouvements')]
class Mouvement
{
    public const array TYPES = [
        'emprunt_sortie' => 'Sortie de boîte',
        'emprunt_retour' => 'Retour de boîte',
        'campagne_creee' => 'Campagne créée',
        'campagne_modifiee' => 'Campagne modifiée',
        'campagne_supprimee' => 'Campagne supprimée',
        'campagne_soudure_affectee' => 'Soudures affectées',
        'campagne_restitution_demandee' => 'Restitution demandée',
        'lot_cree' => 'Lot créé',
        'lot_modifie' => 'Lot modifié',
        'lot_supprime' => 'Lot supprimé',
        'lot_restitution_demandee' => 'Restitution demandée',
        'campagne_statut' => 'Statut campagne',
        'campagne_soudure_ajoutee' => 'Soudures ajoutées',
        'campagne_soudure_retiree' => 'Soudure retirée',
        'user_cree' => 'Utilisateur créé',
        'import' => 'Import de données',
        'purge' => 'Purge de données',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    // @phpstan-ignore-next-line (hydraté par Doctrine)
    private ?int $id = null;

    #[ORM\Column(length: 40)]
    private string $type = '';

    /** Description lisible : « Boîte B74 sortie pour Jean Dupont » */
    #[ORM\Column(type: Types::TEXT)]
    private string $description = '';

    #[ORM\ManyToOne]
    private ?User $user = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $objet = null;

    #[ORM\Column(nullable: true)]
    private ?int $objetId = null;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $details = null;

    #[ORM\Column]
    private DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getTypeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getObjet(): ?string
    {
        return $this->objet;
    }

    public function setObjet(?string $objet): static
    {
        $this->objet = $objet;

        return $this;
    }

    public function getObjetId(): ?int
    {
        return $this->objetId;
    }

    public function setObjetId(?int $objetId): static
    {
        $this->objetId = $objetId;

        return $this;
    }

    /** @return array<string, mixed>|null */
    public function getDetails(): ?array
    {
        return $this->details;
    }

    /** @param array<string, mixed>|null $details */
    public function setDetails(?array $details): static
    {
        $this->details = $details;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }
}
