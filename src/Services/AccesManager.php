<?php

declare(strict_types=1);

namespace App\Services;

use App\Dto\AccesUserInput;
use App\Entity\User;
use App\Repository\LotRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Gestion des accès : création et modification des comptes, bornée au
 * périmètre de l'admin de site quand l'acteur n'est pas super admin.
 * Les méthodes renvoient un message d'erreur métier, ou null au succès.
 */
final class AccesManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $users,
        private readonly LotRepository $lots,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly AuditLogger $audit,
        private readonly Security $security,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function estSuperAdmin(): bool
    {
        $user = $this->security->getUser();

        return $user instanceof User && $user->isSuperAdmin();
    }

    /**
     * @return list<string>
     */
    public function mesSites(): array
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $user->getSites() : [];
    }

    public function peutEditer(User $cible): bool
    {
        if ($this->estSuperAdmin()) {
            return true;
        }

        return $this->estSimple($cible)
            && ($cible->getSites() === [] || array_intersect($cible->getSites(), $this->mesSites()) !== []);
    }

    /**
     * La suppression retire tous les accès : elle n'est possible que si
     * l'utilisateur n'a rien hors du périmètre de l'admin de site.
     */
    public function peutSupprimer(User $cible): bool
    {
        if ($this->estSuperAdmin()) {
            return true;
        }

        return $this->estSimple($cible) && array_diff($cible->getSites(), $this->mesSites()) === [];
    }

    /**
     * Un admin de site voit les utilisateurs simples de son périmètre
     * et ceux qui n'ont pas encore de site (en attente d'attribution).
     *
     * @return list<User>
     */
    public function utilisateursVisibles(): array
    {
        // email est chiffrée : le tri se fait en PHP après déchiffrement.
        $tous = $this->users->findAll();
        usort($tous, static fn (User $gauche, User $droite): int => $gauche->getEmail() <=> $droite->getEmail());
        if ($this->estSuperAdmin()) {
            return $tous;
        }

        return array_values(array_filter(
            $tous,
            fn (User $user): bool => !$user->isAdmin() && !$user->isSuperAdmin()
                && ($user->getSites() === [] || array_intersect($user->getSites(), $this->mesSites()) !== [])
        ));
    }

    /**
     * Sites proposés dans les cases : tous les sites connus pour un admin
     * complet, uniquement les siens pour un admin de site.
     *
     * @return list<string>
     */
    public function sitesAttribuables(): array
    {
        if (!$this->estSuperAdmin()) {
            return $this->mesSites();
        }

        $sites = [];
        foreach (
            $this->entityManager->getConnection()->executeQuery(
                'SELECT DISTINCT site FROM radiogrammes UNION SELECT DISTINCT site FROM boites ORDER BY site'
            )->fetchFirstColumn() as $site
        ) {
            $sites[is_scalar($site) ? (string) $site : ''] = true;
        }
        foreach ($this->users->findAll() as $user) {
            foreach ($user->getSites() as $site) {
                $sites[$site] = true;
            }
        }
        $sites = array_keys($sites);
        sort($sites);

        return $sites;
    }

    public function creer(AccesUserInput $input): ?string
    {
        if (!filter_var($input->email, FILTER_VALIDATE_EMAIL)) {
            return 'Adresse e-mail invalide.';
        }
        if (mb_strlen($input->password) < 8) {
            return 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($this->users->findOneByEmail($input->email) !== null) {
            return "L'utilisateur « {$input->email} » existe déjà : modifiez ses accès dans la liste.";
        }

        $user = (new User())->setEmail($input->email)->setNom($input->nom);
        $user->setSites($this->estSuperAdmin() ? $input->sites : $this->bornesAuPerimetre($input->sites));
        $user->setRoles($this->roleAdmis($input->role, $this->estSuperAdmin()));
        $user->setPassword($this->hasher->hashPassword($user, $input->password));
        $this->entityManager->persist($user);
        // Rattache les lots déclarés avec cet e-mail de responsable ;
        // les sites de leurs campagnes rejoignent son périmètre de lecture.
        foreach ($this->lots->findNonResolusPourEmail($input->email) as $lot) {
            $lot->setResponsable($user);
            if ($user->isResponsable()) {
                $user->addSite($lot->getCampagne()->getSite());
            }
        }
        $complement = $user->getRoles() !== ['ROLE_USER']
            ? ' (' . $this->libelle($user) . ')'
            : ' (sites : ' . implode(', ', $user->getSites()) . ')';
        $this->audit->log('acces_creation', "Utilisateur « {$input->email} » créé" . $complement, $user);
        $this->entityManager->flush();

        return null;
    }

    public function modifier(User $cible, AccesUserInput $input, User $acteur): ?string
    {
        $cible->setNom($input->nom);

        if ($this->estSuperAdmin()) {
            $role = $this->roleAdmis($input->role, true);
            if ($cible === $acteur && $cible->isSuperAdmin() && $role !== ['ROLE_SUPER_ADMIN']) {
                return 'Vous ne pouvez pas retirer votre propre rôle super administrateur.';
            }
            $cible->setRoles($role)->setSites($input->sites);
        }
        if (!$this->estSuperAdmin()) {
            // Les sites hors du périmètre de l'admin de site sont conservés.
            $horsPerimetre = array_diff($cible->getSites(), $this->mesSites());
            $cible->setSites([...$horsPerimetre, ...$this->bornesAuPerimetre($input->sites)]);
            if ($input->rolePoste) {
                $cible->setRoles($this->roleAdmis($input->role, false));
            }
        }

        if ($input->password !== '') {
            if (mb_strlen($input->password) < 8) {
                return 'Le mot de passe doit contenir au moins 8 caractères.';
            }
            $cible->setPassword($this->hasher->hashPassword($cible, $input->password));
        }

        $this->audit->log(
            'acces_modification',
            "Accès de « {$cible->getEmail()} » modifiés : " . ($cible->getRoles() !== ['ROLE_USER'] ? $this->libelle($cible) : 'sites ' . implode(', ', $cible->getSites())),
            $cible
        );
        $this->entityManager->flush();

        return null;
    }

    /**
     * Libellé du rôle principal pour le journal des mouvements.
     */
    public function libelle(User $user): string
    {
        return match (true) {
            $user->isSuperAdmin() => 'super admin',
            $user->isAdmin() => 'admin de site',
            $user->isResponsable() => 'responsable d\'entreprise',
            default => 'utilisateur',
        };
    }

    private function estSimple(User $cible): bool
    {
        return !$cible->isAdmin() && !$cible->isSuperAdmin();
    }

    /**
     * Sites postés bornés au périmètre de l'admin de site ; les écartés
     * sont signalés par un message d'avertissement.
     *
     * @param list<string> $postes
     *
     * @return list<string>
     */
    private function bornesAuPerimetre(array $postes): array
    {
        $acceptes = array_values(array_intersect($postes, $this->mesSites()));
        if (\count($acceptes) !== \count($postes)) {
            $session = $this->requestStack->getSession();
            if ($session instanceof FlashBagAwareSessionInterface) {
                $session->getFlashBag()->add(
                    'warning',
                    'Les sites hors de votre périmètre ont été écartés : ' . implode(', ', array_diff($postes, $acceptes))
                );
            }
        }

        return $acceptes;
    }

    /**
     * Rôle demandé par le formulaire, borné à ce que l'acteur peut
     * attribuer : tous les rôles pour le super admin, seulement
     * responsable d'entreprise pour un admin de site.
     *
     * @return list<string>
     */
    private function roleAdmis(?string $role, bool $tousLesRoles): array
    {
        $admis = $tousLesRoles ? ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN', 'ROLE_RESPONSABLE'] : ['ROLE_RESPONSABLE'];

        return \in_array($role, $admis, true) ? [$role] : ['ROLE_USER'];
    }
}
