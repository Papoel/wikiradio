<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\Boite;
use App\Repository\BoiteRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Alimente le registre des boîtes à partir des radiogrammes (lieu majoritaire de chaque boîte).
 */
class BoiteSynchronizer
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BoiteRepository $boites,
    ) {
    }

    /**
     * @return array{creees: int, deplacees: int}
     */
    public function synchroniser(): array
    {
        /** @var list<array{site: string, boite: string, traversee: ?string, armoire: ?string, etagere: ?string}> $rows */
        $rows = $this->entityManager->getConnection()->executeQuery(<<<SQL
            SELECT site, boite, traversee, armoire, etagere
            FROM (
                SELECT site, boite, traversee, armoire, etagere,
                       ROW_NUMBER() OVER (PARTITION BY site, boite ORDER BY COUNT(*) DESC) AS rn
                FROM radiogrammes
                WHERE boite IS NOT NULL AND boite != ''
                GROUP BY site, boite, traversee, armoire, etagere
            ) ranked
            WHERE rn = 1
        SQL)->fetchAllAssociative();

        $existantes = [];
        foreach ($this->boites->findAll() as $boite) {
            $existantes[mb_strtoupper($boite->getSite() . '|' . $boite->getNumero())] = $boite;
        }

        $creees = $deplacees = 0;
        foreach ($rows as $row) {
            $boite = $existantes[mb_strtoupper($row['site'] . '|' . $row['boite'])] ?? null;
            if ($boite === null) {
                $boite = (new Boite())->setSite($row['site'])->setNumero($row['boite']);
                $this->entityManager->persist($boite);
                ++$creees;
            } elseif ($boite->getTraversee() !== $row['traversee'] || $boite->getArmoire() !== $row['armoire'] || $boite->getEtagere() !== $row['etagere']) {
                ++$deplacees;
            }
            $boite->setTraversee($row['traversee'])->setArmoire($row['armoire'])->setEtagere($row['etagere']);
        }
        $this->entityManager->flush();

        return ['creees' => $creees, 'deplacees' => $deplacees];
    }
}
