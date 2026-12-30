<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Services\AuditLogger;
use App\Services\PurgeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Purges de la base, réservées au super administrateur.
 * Chaque action passe par un aperçu (compteurs par table) avant
 * la confirmation qui exécute la purge en transaction.
 */
#[Route('/administration/base', name: 'app_admin_base_')]
#[IsGranted('ROLE_SUPER_ADMIN')]
class MaintenanceController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(PurgeService $purge): Response
    {
        return $this->render('admin/base.html.twig', [
            'actions' => PurgeService::ACTIONS,
            'sites' => $purge->sites(),
            'apercu' => null,
        ]);
    }

    #[Route('/apercu', name: 'apercu', methods: ['POST'])]
    public function apercu(Request $request, PurgeService $purge): Response
    {
        if (!$this->isCsrfTokenValid('base', $request->request->getString('_csrf_token'))) {
            throw $this->createAccessDeniedException();
        }

        [$action, $site] = $this->parametres($request);
        if ($action === null || ($site === null && in_array($action, PurgeService::ACTIONS_SITE, true))) {
            $this->addFlash('error', 'Choisissez une action et un site.');

            return $this->redirectToRoute('app_admin_base_index');
        }

        return $this->render('admin/base.html.twig', [
            'actions' => PurgeService::ACTIONS,
            'sites' => $purge->sites(),
            'apercu' => [
                'action' => $action,
                'site' => $site,
                'lignes' => $purge->apercu($action, $site),
            ],
        ]);
    }

    #[Route('/executer', name: 'executer', methods: ['POST'])]
    public function executer(Request $request, PurgeService $purge, AuditLogger $audit, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('base_executer', $request->request->getString('_csrf_token'))) {
            throw $this->createAccessDeniedException();
        }

        [$action, $site] = $this->parametres($request);
        $user = $this->getUser();
        if ($action === null || ($site === null && in_array($action, PurgeService::ACTIONS_SITE, true)) || !$user instanceof User) {
            $this->addFlash('error', 'Action de purge invalide.');

            return $this->redirectToRoute('app_admin_base_index');
        }

        $resultat = $purge->executer($action, $site, (int) $user->getId());
        $total = array_sum(array_column($resultat, 'nombre'));
        $cible = $site !== null ? "du site {$site}" : ($action === 'users' ? 'des utilisateurs' : 'du journal des mouvements');
        $audit->log('purge', "Purge {$cible} : {$total} ligne(s) supprimée(s) ou modifiée(s)");
        $entityManager->flush();
        $this->addFlash('success', "Purge {$cible} terminée : {$total} ligne(s) supprimée(s) ou modifiée(s).");

        return $this->redirectToRoute('app_admin_base_index');
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function parametres(Request $request): array
    {
        $action = $request->request->getString('action');
        $site = mb_strtoupper(trim($request->request->getString('site')));

        return [
            array_key_exists($action, PurgeService::ACTIONS) ? $action : null,
            $site !== '' ? $site : null,
        ];
    }
}
