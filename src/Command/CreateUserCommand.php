<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Lot;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-user',
    description: 'Crée un utilisateur WikiRadio (super admin par défaut)',
)]
class CreateUserCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly UserRepository $userRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Adresse email de l\'utilisateur')
            ->addOption('password', 'p', InputOption::VALUE_REQUIRED, 'Mot de passe (demandé interactivement sinon)')
            ->addOption('role', 'r', InputOption::VALUE_REQUIRED, 'Rôle attribué : ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_RESPONSABLE ou vide', 'ROLE_SUPER_ADMIN')
            ->addOption('site', 's', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Sites visibles (répétable)')
            ->addOption('nom', null, InputOption::VALUE_REQUIRED, 'Nom affiché dans les suivis et le journal');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle($input, $output);
        $style->title('Création d\'un utilisateur WikiRadio');

        $email = (string) $input->getArgument('email');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $style->error("L'adresse email « {$email} » est invalide.");
            return Command::FAILURE;
        }

        $password = $input->getOption('password') ?? $style->askHidden('Mot de passe');
        if (empty($password) || mb_strlen($password) < 8) {
            $style->error('Le mot de passe doit contenir au moins 8 caractères.');
            return Command::FAILURE;
        }

        if ($this->userRepository->findOneBy(['email' => $email]) !== null) {
            $style->warning("Un utilisateur avec l'email « {$email} » existe déjà.");
            return Command::FAILURE;
        }

        $user = (new User())
            ->setEmail($email)
            ->setNom($input->getOption('nom'))
            ->setRoles([(string) $input->getOption('role')])
            ->setSites($input->getOption('site'))
            ->setPassword($this->passwordHasher->hashPassword(new User(), $password));

        $this->entityManager->persist($user);
        // Rattache les lots déclarés avec cet e-mail de responsable ;
        // les sites de leurs campagnes rejoignent son périmètre de lecture.
        $lots = $this->entityManager->getRepository(Lot::class)->findNonResolusPourEmail(mb_strtolower($email));
        foreach ($lots as $lot) {
            $lot->setResponsable($user);
            if ($user->isResponsable()) {
                $user->addSite($lot->getCampagne()->getSite());
            }
        }
        $this->entityManager->flush();

        $style->success("Utilisateur « {$email} » créé avec le rôle " . implode(', ', $user->getRoles()));

        return Command::SUCCESS;
    }
}
