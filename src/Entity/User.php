<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Doctrine\DBAL\Types\Types;
use DateTimeImmutable;
use Symfony\Component\KeyManagement\Bridge\DoctrineOrm\Attribute\BlindIndexed;
use Symfony\Component\KeyManagement\Bridge\DoctrineOrm\Attribute\Encrypted;
use Override;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['emailIndex'])]
#[ORM\Index(columns: ['email_index'], name: 'IDX_USER_EMAIL_INDEX')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    // @phpstan-ignore-next-line (hydraté par Doctrine)
    private ?int $id = null;

    #[ORM\Column]
    #[Encrypted(key: 'user.email')]
    #[Assert\NotBlank]
    #[Assert\Email]
    private string $email = '';

    /**
     * Blind index de $email : tag déterministe rempli par le listener
     * du bundle à chaque flush. Permet la recherche par e-mail.
     */
    #[ORM\Column(length: 64)]
    #[BlindIndexed('email', 'user-email')]
    private string $emailIndex = '';

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $nom = null;

    /**
     * @var list<string>
     */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private string $password = '';

    /**
     * Sites dont l'utilisateur peut consulter les radiogrammes.
     * Vide pour un non-admin = aucun site. Ignoré pour ROLE_SUPER_ADMIN (tous les sites).
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $sites = [];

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

    public function getEmail(): string
    {
        return $this->email;
    }

    /** Tag HMAC de la blind index, rempli par le listener à chaque flush. */
    public function getEmailIndex(): string
    {
        return $this->emailIndex;
    }

    public function setEmail(string $email): static
    {
        // Point d'entrée unique : on plie l'adresse ici pour que la blind
        // index (sensible à la casse de la partie locale) reste cohérente.
        $this->email = mb_strtolower($email);

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = $nom !== null && trim($nom) !== '' ? trim($nom) : null;

        return $this;
    }

    /**
     * Nom affiché : le nom saisi ou l'e-mail à défaut.
     */
    public function getDisplayName(): string
    {
        return $this->nom ?? $this->email;
    }

    #[Override]
    public function getUserIdentifier(): string
    {
        assert($this->email !== '');

        return $this->email;
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * Admin de site : gère les accès et les imports de ses sites,
     * mais reste limité aux radiogrammes de ces sites.
     */
    public function isAdmin(): bool
    {
        return in_array('ROLE_ADMIN', $this->roles, true);
    }

    /**
     * Super administrateur : tous les droits et tous les sites.
     */
    public function isSuperAdmin(): bool
    {
        return in_array('ROLE_SUPER_ADMIN', $this->roles, true);
    }

    /**
     * Admin de site au sens strict (ROLE_ADMIN sans ROLE_SUPER_ADMIN).
     */
    public function isSiteAdmin(): bool
    {
        return $this->isAdmin() && !$this->isSuperAdmin();
    }

    /**
     * Responsable d'entreprise : peut seulement ajouter et retirer des
     * soudures des lots dont il est le responsable.
     */
    public function isResponsable(): bool
    {
        return in_array('ROLE_RESPONSABLE', $this->roles, true);
    }

    /**
     * Le lot appartient à ce responsable : la FK responsable fait foi
     * quand elle est renseignée, sinon l'e-mail du lot sert de repli
     * (données antérieures au lien, ou saisie non résolue).
     */
    public function gereLot(Lot $lot): bool
    {
        if (!$this->isResponsable()) {
            return false;
        }
        if ($lot->getResponsable() !== null) {
            return $lot->getResponsable()->getId() === $this->getId();
        }

        return $lot->getResponsableEmail() !== null
            && mb_strtolower($lot->getResponsableEmail()) === mb_strtolower($this->email);
    }

    /**
     * @return list<string>
     */
    public function getSites(): array
    {
        return $this->sites;
    }

    /**
     * @param list<string> $sites
     */
    public function setSites(array $sites): static
    {
        $this->sites = array_values(array_unique(array_map(
            static fn (string $site): string => mb_strtoupper(trim($site)),
            array_filter($sites, static fn (string $site): bool => trim($site) !== '')
        )));

        return $this;
    }

    public function addSite(string $site): static
    {
        $site = mb_strtoupper(trim($site));
        if ($site !== '' && !in_array($site, $this->sites, true)) {
            $this->sites[] = $site;
        }

        return $this;
    }

    #[Override]
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function eraseCredentials(): void
    {
    }
}
