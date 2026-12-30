<?php

declare(strict_types=1);

namespace App\Command;

use App\Services\RelanceService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Scheduler\Attribute\AsCronTask;
use Override;
use DateTimeImmutable;

#[AsCommand(
    name: 'app:send-loan-reminders',
    description: 'Envoie les relances de restitution dues (J-7, J, puis chaque semaine)',
)]
#[AsCronTask('0 7 * * *', timezone: 'Europe/Paris')]
class SendLoanRemindersCommand extends Command
{
    public function __construct(private readonly RelanceService $relances)
    {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Liste les relances dues sans les envoyer');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle($input, $output);
        $lignes = $this->relances->envoyerDues(new DateTimeImmutable('today'), (bool) $input->getOption('dry-run'));

        if ($lignes === []) {
            $style->success('Aucune relance à envoyer.');
            return Command::SUCCESS;
        }
        $style->listing($lignes);

        return Command::SUCCESS;
    }
}
