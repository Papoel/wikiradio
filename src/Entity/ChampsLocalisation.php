<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Champs de localisation physique partagés : travée, armoire, étagère.
 * Utilisé par Boite et par les lignes de soudure (RadiogrammeChamps).
 */
trait ChampsLocalisation
{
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
}
