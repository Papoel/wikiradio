<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\AccesUserInput;
use App\Entity\User;
use App\Services\AccesManager;
use App\Services\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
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
    use ChecksCsrf;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CsrfTokenManagerInterface $csrf,
        private readonly AuditLogger $audit,
        private readonly AccesManager $acces,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $visibles = $this->acces->utilisateursVisibles();

        return $this->render('acces/index.html.twig', [
            'users' => $visibles,
            'gerables' => array_flip(array_map(static fn (User $user): int => (int) $user->getId(), array_filter($visibles, $this->acces->peutEditer(...)))),
            'supprimables' => array_flip(array_map(static fn (User $user): int => (int) $user->getId(), array_filter($visibles, $this->acces->peutSupprimer(...)))),
            'sites' => $this->acces->sitesAttribuables(),
            'peut_creer_admin' => $this->acces->estSuperAdmin(),
        ]);
    }

    #[IsCsrfTokenValid('acces_new', tokenKey: '_csrf_token')]
    #[Route('/nouveau', name: 'new', methods: ['POST'])]
    public function new(Request $request): Response
    {
        $input = AccesUserInput::fromRequest($request);
        $erreur = $this->acces->creer($input);
        if ($erreur !== null) {
            $this->addFlash('error', $erreur);

            return $this->redirectToRoute('app_acces_index');
        }

        $this->addFlash('success', "Utilisateur « {$input->email} » créé.");

        return $this->redirectToRoute('app_acces_index');
    }

    #[Route('/{id}', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(User $user, Request $request): Response
    {
        if (!$this->acces->peutEditer($user)) {
            throw $this->createAccessDeniedException("Cet utilisateur ne relève pas de votre périmètre.");
        }

        if ($request->isMethod('POST')) {
            $this->checkCsrf($request, 'acces_edit');
            $acteur = $this->getUser();
            assert($acteur instanceof User);
            $erreur = $this->acces->modifier($user, AccesUserInput::fromRequest($request), $acteur);
            if ($erreur !== null) {
                $this->addFlash('error', $erreur);

                return $this->redirectToRoute('app_acces_edit', ['id' => $user->getId()]);
            }

            $this->addFlash('success', "Accès de « {$user->getEmail()} » enregistrés.");

            return $this->redirectToRoute('app_acces_index');
        }

        return $this->render('acces/edit.html.twig', [
            'user' => $user,
            'sites' => $this->acces->sitesAttribuables(),
            'peut_gerer_roles' => $this->acces->estSuperAdmin(),
        ]);
    }

    #[IsCsrfTokenValid('acces_delete', tokenKey: '_csrf_token')]
    #[Route('/{id}/supprimer', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(User $user): Response
    {

        if ($user === $this->getUser()) {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            return $this->redirectToRoute('app_acces_index');
        }
        if (!$this->acces->peutSupprimer($user)) {
            $this->addFlash('error', "Cet utilisateur a des accès hors de votre périmètre.");
            return $this->redirectToRoute('app_acces_index');
        }

        $this->audit->log('acces_suppression', "Utilisateur « {$user->getEmail()} » supprimé", $user);
        $this->entityManager->remove($user);
        $this->entityManager->flush();
        $this->addFlash('success', "Utilisateur « {$user->getEmail()} » supprimé.");

        return $this->redirectToRoute('app_acces_index');
    }
}
