<?php

namespace App\Entity;

use App\Repository\RadiogrammeErrorRepository;
use DateTime;
use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * @SuppressWarnings(PHPMD.UnusedPrivateField) accesseurs dans RadiogrammeChamps, hydratation par réflexion
 */
#[ORM\Entity(repositoryClass: RadiogrammeErrorRepository::class)]
#[ORM\Table(name: 'radiogrammes_errors')]
#[ORM\HasLifecycleCallbacks]
class RadiogrammeError
{
    use RadiogrammeChamps;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $traversee = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $uniqueValue = null;

    #[ORM\Column(length: 255)]
    private string $errorType = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $errorMessage = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private DateTimeInterface $createdAt;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?DateTimeInterface $updatedAt = null;

    #[ORM\Column]
    private bool $isResolved = false;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fichier = null;

    #[ORM\Column(nullable: true)]
    private ?int $ligneSource = null;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $importToken = null;

    /** Valeurs brutes de la ligne rejetée, aux clés canoniques.
     * @var array<string, string>|null
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $donnees = null;

    public function __construct()
    {
        $this->createdAt = new DateTime();
    }

    public function getErrorType(): string
    {
        return $this->errorType;
    }

    public function setErrorType(string $errorType): static
    {
        $this->errorType = $errorType;

        return $this;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function setErrorMessage(?string $errorMessage): static
    {
        $this->errorMessage = $errorMessage;

        return $this;
    }

    public function getCreatedAt(): DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function isResolved(): bool
    {
        return $this->isResolved;
    }

    public function setIsResolved(bool $isResolved): static
    {
        $this->isResolved = $isResolved;

        return $this;
    }

    public function getFichier(): ?string
    {
        return $this->fichier;
    }

    public function setFichier(?string $fichier): static
    {
        $this->fichier = $fichier;

        return $this;
    }

    public function getLigneSource(): ?int
    {
        return $this->ligneSource;
    }

    public function setLigneSource(?int $ligneSource): static
    {
        $this->ligneSource = $ligneSource;

        return $this;
    }

    public function getImportToken(): ?string
    {
        return $this->importToken;
    }

    public function setImportToken(?string $importToken): static
    {
        $this->importToken = $importToken;

        return $this;
    }

    /** @return array<string, string>|null */
    public function getDonnees(): ?array
    {
        return $this->donnees;
    }

    /** @param array<string, string>|null $donnees */
    public function setDonnees(?array $donnees): static
    {
        $this->donnees = $donnees;

        return $this;
    }

    /**
     * Met à jour la date de mise à jour avant la persistance
     */
    #[ORM\PreUpdate]
    public function updateTimestamps(): void
    {
        $this->updatedAt = new DateTime();
    }
}
