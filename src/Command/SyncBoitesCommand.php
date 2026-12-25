<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Boite;
use App\Repository\BoiteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:sync-boites',
    description: 'Synchronise la table boites à partir des radiogrammes (une boîte = lieu majoritaire)',
)]
class SyncBoitesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BoiteRepository $boiteRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle($input, $output);
        $style->title('Synchronisation des boîtes');

        // Pour chaque (site, boite), le lieu majoritaire parmi ses radiogrammes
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

        $style->progressStart(count($rows));
        $created = $updated = 0;

        foreach ($rows as $row) {
            $boite = $this->boiteRepository->findOneBy(['site' => $row['site'], 'numero' => $row['boite']]);
            if ($boite === null) {
                $boite = (new Boite())->setSite($row['site'])->setNumero($row['boite']);
                $this->entityManager->persist($boite);
                ++$created;
            } elseif (
                $boite->getTraversee() !== $row['traversee']
                || $boite->getArmoire() !== $row['armoire']
                || $boite->getEtagere() !== $row['etagere']
            ) {
                ++$updated;
            }

            $boite->setTraversee($row['traversee'])
                ->setArmoire($row['armoire'])
                ->setEtagere($row['etagere']);

            $style->progressAdvance();
        }

        $this->entityManager->flush();
        $style->progressFinish();
        $style->success("{$created} boîte(s) créée(s), {$updated} localisation(s) mise(s) à jour.");

        return Command::SUCCESS;
    }
}
