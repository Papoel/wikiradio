<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Repository\LotRepository;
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
use Override;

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
        private readonly LotRepository $lotRepository,
    ) {
        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Adresse email de l\'utilisateur')
            ->addOption('password', 'p', InputOption::VALUE_REQUIRED, 'Mot de passe (demandé interactivement sinon)')
            ->addOption('role', 'r', InputOption::VALUE_REQUIRED, 'Rôle attribué : ROLE_SUPER_ADMIN, ROLE_ADMIN, ROLE_RESPONSABLE ou vide', 'ROLE_SUPER_ADMIN')
            ->addOption('site', 's', InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Sites visibles (répétable)')
            ->addOption('nom', null, InputOption::VALUE_REQUIRED, 'Nom affiché dans les suivis et le journal');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle($input, $output);
        $style->title('Création d\'un utilisateur WikiRadio');

        $email = is_scalar($valeur = $input->getArgument('email')) ? (string) $valeur : '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $style->error("L'adresse email « {$email} » est invalide.");
            return Command::FAILURE;
        }

        $password = is_scalar($valeur = $input->getOption('password') ?? $style->askHidden('Mot de passe')) ? (string) $valeur : '';
        if (mb_strlen($password) < 8) {
            $style->error('Le mot de passe doit contenir au moins 8 caractères.');
            return Command::FAILURE;
        }

        if ($this->userRepository->findOneBy(['email' => $email]) !== null) {
            $style->warning("Un utilisateur avec l'email « {$email} » existe déjà.");
            return Command::FAILURE;
        }

        $user = $this->creerUtilisateur($input, $email, $password);
        $this->entityManager->persist($user);
        $this->lierLots($user, $email);
        $this->entityManager->flush();

        $style->success("Utilisateur « {$email} » créé avec le rôle " . implode(', ', $user->getRoles()));

        return Command::SUCCESS;
    }

    private function creerUtilisateur(InputInterface $input, string $email, string $password): User
    {
        return (new User())
            ->setEmail($email)
            ->setNom($this->option($input, 'nom'))
            ->setRoles([$this->option($input, 'role') ?? 'ROLE_USER'])
            ->setSites(array_map(
                static fn (mixed $valeur): string => is_scalar($valeur) ? (string) $valeur : '',
                array_values((array) $input->getOption('site'))
            ))
            ->setPassword($this->passwordHasher->hashPassword(new User(), $password));
    }

    /**
     * Rattache les lots déclarés avec cet e-mail de responsable ;
     * les sites de leurs campagnes rejoignent son périmètre de lecture.
     */
    private function lierLots(User $user, string $email): void
    {
        foreach ($this->lotRepository->findNonResolusPourEmail(mb_strtolower($email)) as $lot) {
            $lot->setResponsable($user);
            if ($user->isResponsable()) {
                $user->addSite($lot->getCampagne()->getSite());
            }
        }
    }

    private function option(InputInterface $input, string $nom): ?string
    {
        $valeur = $input->getOption($nom);

        return is_scalar($valeur) ? (string) $valeur : null;
    }
}
