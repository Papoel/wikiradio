<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\RadiogrammeRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @SuppressWarnings(PHPMD.UnusedPrivateField) accesseurs dans RadiogrammeChamps, hydratation par réflexion
 */
#[ORM\Entity(repositoryClass: RadiogrammeRepository::class)]
#[ORM\Table(name: 'radiogrammes')]
#[ORM\HasLifecycleCallbacks]
class Radiogramme
{
    use RadiogrammeChamps;

    #[ORM\Column(length: 20)]
    private ?string $traversee = null;

    #[ORM\Column(length: 255, nullable: true, unique: true)]
    private ?string $uniqueValue = null;
}
