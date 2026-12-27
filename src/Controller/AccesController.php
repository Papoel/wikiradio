<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Lot;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Services\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Gestion des accès : chaque utilisateur voit les radiogrammes des sites
 * qui lui sont attribués. Les administrateurs voient tout.
 *
 * Un ROLE_ADMIN (admin de site) gère les utilisateurs simples de ses propres
 * sites : il ne peut attribuer que ses sites, les autres sont conservés à
 * l'édition. Seul le ROLE_SUPER_ADMIN gère les rôles.
 */
#[Route('/acces', name: 'app_acces_')]
#[IsGranted('ROLE_ADMIN')]
class AccesController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CsrfTokenManagerInterface $csrf,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly AuditLogger $audit,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(UserRepository $users): Response
    {
        $visibles = $this->utilisateursVisibles($users);

        return $this->render('acces/index.html.twig', [
            'users' => $visibles,
            'gerables' => array_flip(array_map(static fn (User $u): ?int => $u->getId(), array_filter($visibles, $this->peutEditer(...)))),
            'supprimables' => array_flip(array_map(static fn (User $u): ?int => $u->getId(), array_filter($visibles, $this->peutSupprimer(...)))),
            'sites' => $this->sitesAttribuables($users),
            'peut_creer_admin' => $this->estSuperAdmin(),
        ]);
    }

    #[Route('/nouveau', name: 'new', methods: ['POST'])]
    public function new(Request $request, UserRepository $users): Response
    {
        $this->checkCsrf($request, 'acces_new');

        $email = mb_strtolower(trim($request->request->getString('email')));
        $password = (string) $request->request->get('password');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->addFlash('error', 'Adresse e-mail invalide.');
        } elseif (mb_strlen($password) < 8) {
            $this->addFlash('error', 'Le mot de passe doit contenir au moins 8 caractères.');
        } elseif ($users->findOneBy(['email' => $email]) !== null) {
            $this->addFlash('error', "L'utilisateur « {$email} » existe déjà : modifiez ses accès dans la liste.");
        } else {
            $user = (new User())->setEmail($email)
                ->setNom($request->request->getString('nom') ?: null);
            if ($this->estSuperAdmin()) {
                $user->setSites($this->sitesPostes($request));
            } else {
                $user->setSites($this->sitesDansMonPerimetre($request));
            }
            $user->setRoles($this->rolePoste($request, $this->estSuperAdmin()));
            $user->setPassword($this->hasher->hashPassword($user, $password));
            $this->entityManager->persist($user);
            // Rattache les lots déclarés avec cet e-mail de responsable ;
            // les sites de leurs campagnes rejoignent son périmètre de lecture.
            $lots = $this->entityManager->getRepository(Lot::class)->findNonResolusPourEmail($email);
            foreach ($lots as $lot) {
                $lot->setResponsable($user);
                if ($user->isResponsable()) {
                    $user->addSite($lot->getCampagne()->getSite());
                }
            }
            $this->audit->log('acces_creation', "Utilisateur « {$email} » créé" . ($user->getRoles() !== ['ROLE_USER'] ? ' (' . $this->libelleRole($user) . ')' : ' (sites : ' . implode(', ', $user->getSites()) . ')'), $user);
            $this->entityManager->flush();
            $this->addFlash('success', "Utilisateur « {$email} » créé.");
        }

        return $this->redirectToRoute('app_acces_index');
    }

    #[Route('/{id}', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(User $user, Request $request, UserRepository $users): Response
    {
        if (!$this->peutEditer($user)) {
            throw $this->createAccessDeniedException("Cet utilisateur ne relève pas de votre périmètre.");
        }

        if ($request->isMethod('POST')) {
            $this->checkCsrf($request, 'acces_edit');
            $user->setNom($request->request->getString('nom') ?: null);

            if ($this->estSuperAdmin()) {
                $role = $this->rolePoste($request, true);
                if ($user === $this->getUser() && $user->isSuperAdmin() && $role !== ['ROLE_SUPER_ADMIN']) {
                    $this->addFlash('error', 'Vous ne pouvez pas retirer votre propre rôle super administrateur.');
                    return $this->redirectToRoute('app_acces_index');
                }
                $user->setRoles($role)
                    ->setSites($this->sitesPostes($request));
            } else {
                // Les sites hors du périmètre de l'admin de site sont conservés.
                $horsPerimetre = array_diff($user->getSites(), $this->mesSites());
                $user->setSites([...$horsPerimetre, ...$this->sitesDansMonPerimetre($request)]);
                if ($request->request->has('role')) {
                    $user->setRoles($this->rolePoste($request, false));
                }
            }

            $password = (string) $request->request->get('password');
            if ($password !== '') {
                if (mb_strlen($password) < 8) {
                    $this->addFlash('error', 'Le mot de passe doit contenir au moins 8 caractères.');

                    return $this->redirectToRoute('app_acces_edit', ['id' => $user->getId()]);
                }
                $user->setPassword($this->hasher->hashPassword($user, $password));
            }

            $this->audit->log(
                'acces_modification',
                "Accès de « {$user->getEmail()} » modifiés : " . ($user->getRoles() !== ['ROLE_USER'] ? $this->libelleRole($user) : 'sites ' . implode(', ', $user->getSites())),
                $user
            );
            $this->entityManager->flush();
            $this->addFlash('success', "Accès de « {$user->getEmail()} » enregistrés.");

            return $this->redirectToRoute('app_acces_index');
        }

        return $this->render('acces/edit.html.twig', [
            'user' => $user,
            'sites' => $this->sitesAttribuables($users),
            'peut_gerer_roles' => $this->estSuperAdmin(),
        ]);
    }

    #[Route('/{id}/supprimer', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(User $user, Request $request): Response
    {
        $this->checkCsrf($request, 'acces_delete');

        if ($user === $this->getUser()) {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        } elseif (!$this->peutSupprimer($user)) {
            $this->addFlash('error', "Cet utilisateur a des accès hors de votre périmètre.");
        } else {
            $this->audit->log('acces_suppression', "Utilisateur « {$user->getEmail()} » supprimé", $user);
            $this->entityManager->remove($user);
            $this->entityManager->flush();
            $this->addFlash('success', "Utilisateur « {$user->getEmail()} » supprimé.");
        }

        return $this->redirectToRoute('app_acces_index');
    }

    /**
     * Un super admin gère tout le monde ; un admin de site modifie les
     * utilisateurs simples de son périmètre ou encore sans site.
     */
    private function peutEditer(User $cible): bool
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
    private function peutSupprimer(User $cible): bool
    {
        if ($this->estSuperAdmin()) {
            return true;
        }

        return $this->estSimple($cible) && array_diff($cible->getSites(), $this->mesSites()) === [];
    }

    private function estSimple(User $cible): bool
    {
        return !$cible->isAdmin() && !$cible->isSuperAdmin();
    }

    /**
     * @return list<User>
     */
    private function utilisateursVisibles(UserRepository $users): array
    {
        $tous = $users->findBy([], ['email' => 'ASC']);
        if ($this->estSuperAdmin()) {
            return $tous;
        }

        // Un admin de site voit les utilisateurs simples de son périmètre
        // et ceux qui n'ont pas encore de site (en attente d'attribution).
        return array_values(array_filter(
            $tous,
            fn (User $u): bool => !$u->isAdmin() && !$u->isSuperAdmin()
                && ($u->getSites() === [] || array_intersect($u->getSites(), $this->mesSites()) !== [])
        ));
    }

    /**
     * Sites proposés dans les cases : tous les sites connus pour un admin
     * complet, uniquement les siens pour un admin de site.
     *
     * @return list<string>
     */
    private function sitesAttribuables(UserRepository $users): array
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
            $sites[(string) $site] = true;
        }
        foreach ($users->findAll() as $user) {
            foreach ($user->getSites() as $site) {
                $sites[$site] = true;
            }
        }
        $sites = array_keys($sites);
        sort($sites);

        return $sites;
    }

    /**
     * @return list<string>
     */
    private function mesSites(): array
    {
        $user = $this->getUser();

        return $user instanceof User ? $user->getSites() : [];
    }

    /**
     * @return list<string>
     */
    private function sitesPostes(Request $request): array
    {
        $sites = array_map('strval', $request->request->all('sites'));
        // Champ libre « autre site » : un ou plusieurs codes séparés par , ; ou espaces.
        $libres = preg_split('/[\s,;]+/', trim($request->request->getString('sites_libres')), -1, \PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values([...$sites, ...$libres]);
    }

    /**
     * @return list<string>
     */
    private function sitesDansMonPerimetre(Request $request): array
    {
        $postes = $this->sitesPostes($request);
        $acceptes = array_intersect($postes, $this->mesSites());
        if (count($acceptes) !== count($postes)) {
            $this->addFlash('warning', 'Les sites hors de votre périmètre ont été écartés : ' . implode(', ', array_diff($postes, $acceptes)));
        }

        return array_values($acceptes);
    }

    /**
     * Rôle posté par le formulaire. Le super admin choisit parmi tous les
     * rôles ; un admin de site choisit seulement entre utilisateur simple
     * et responsable d'entreprise.
     *
     * @return list<string>
     */
    private function rolePoste(Request $request, bool $tousLesRoles): array
    {
        $role = $request->request->getString('role');
        $admis = $tousLesRoles ? ['ROLE_ADMIN', 'ROLE_SUPER_ADMIN', 'ROLE_RESPONSABLE'] : ['ROLE_RESPONSABLE'];

        return \in_array($role, $admis, true) ? [$role] : ['ROLE_USER'];
    }

    private function libelleRole(User $user): string
    {
        return match (true) {
            $user->isSuperAdmin() => 'super admin',
            $user->isAdmin() => 'admin de site',
            $user->isResponsable() => 'responsable d\'entreprise',
            default => 'utilisateur',
        };
    }

    private function estSuperAdmin(): bool
    {
        $user = $this->getUser();

        return $user instanceof User && $user->isSuperAdmin();
    }

    private function checkCsrf(Request $request, string $id): void
    {
        if (!$this->csrf->isTokenValid(new CsrfToken($id, (string) $request->request->get('_csrf_token')))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
