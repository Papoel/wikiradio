<?php

declare(strict_types=1);

namespace App\Command;

use App\Services\BoiteSynchronizer;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Override;

#[AsCommand(
    name: 'app:sync-boites',
    description: 'Synchronise la table boites à partir des radiogrammes (une boîte = lieu majoritaire)',
)]
class SyncBoitesCommand extends Command
{
    public function __construct(private readonly BoiteSynchronizer $synchronizer)
    {
        parent::__construct();
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle($input, $output);
        $style->title('Synchronisation des boîtes');

        ['creees' => $creees, 'deplacees' => $deplacees] = $this->synchronizer->synchroniser();
        $style->success("{$creees} boîte(s) créée(s), {$deplacees} localisation(s) mise(s) à jour.");

        return Command::SUCCESS;
    }
}
