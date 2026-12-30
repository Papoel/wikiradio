<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\Campagne;
use App\Entity\CampagneSoudure;
use App\Entity\Lot;
use App\Entity\Radiogramme;

/**
 * Rattachement des soudures à une campagne : dédoublonnage sur les
 * radiogrammes déjà présents et position séquentielle.
 */
final class CampagneSoudures
{
    /** Le lot de la campagne par son id, null s'il n'en fait pas partie. */
    public function lotDe(Campagne $campagne, int $lotId): ?Lot
    {
        foreach ($campagne->getLots() as $lot) {
            if ($lot->getId() === $lotId) {
                return $lot;
            }
        }

        return null;
    }

    /**
     * Rattache des radiogrammes à la campagne comme soudures.
     * Les radiogrammes déjà présents sont ignorés.
     *
     * @param iterable<Radiogramme> $radiogrammes
     *
     * @return int nombre de soudures réellement ajoutées
     */
    public function integrer(Campagne $campagne, ?Lot $lot, iterable $radiogrammes): int
    {
        $presents = [];
        foreach ($campagne->getSoudures() as $soudure) {
            $presents[$soudure->getRadiogramme()->getId()] = true;
        }

        $ajoutees = 0;
        foreach ($radiogrammes as $radiogramme) {
            if (isset($presents[$radiogramme->getId()])) {
                continue;
            }
            $campagne->addSoudure(
                (new CampagneSoudure())
                    ->setRadiogramme($radiogramme)
                    ->setLot($lot)
                    ->setPosition($campagne->getNextPosition())
            );
            $presents[$radiogramme->getId()] = true;
            ++$ajoutees;
        }

        return $ajoutees;
    }

    /**
     * Même chose qu'integrer(), en ignorant aussi les radiogrammes d'un
     * autre site que celui de la campagne (ajout fortuit depuis la recherche).
     *
     * @param iterable<Radiogramme> $radiogrammes
     */
    public function integrerSelection(Campagne $campagne, ?Lot $lot, iterable $radiogrammes): int
    {
        $memesSite = [];
        foreach ($radiogrammes as $radiogramme) {
            if ($radiogramme->getSite() === $campagne->getSite()) {
                $memesSite[] = $radiogramme;
            }
        }

        return $this->integrer($campagne, $lot, $memesSite);
    }
}
