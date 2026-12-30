<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\SiteScope;
use App\Services\StatsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Tableau de bord : chaque admin de site voit les statistiques de ses
 * sites, le super administrateur a la vue nationale.
 */
#[Route('/administration', name: 'app_admin_')]
#[IsGranted('ROLE_ADMIN')]
class StatistiquesController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(StatsService $stats, SiteScope $scope): Response
    {
        $parSite = $stats->parSite($scope->sites());

        $totaux = [
            'radiogrammes' => 0, 'ips' => 0, 'qs' => 0, 'boites' => 0, 'sorties' => 0,
            'emprunts' => 0, 'retards' => 0, 'campagnes_actives' => 0, 'erreurs' => 0,
            'observations' => 0, 'observations_traitees' => 0,
        ];
        foreach ($parSite as $ligne) {
            foreach (array_keys($totaux) as $clef) {
                $totaux[$clef] += $ligne[$clef];
            }
        }

        return $this->render('admin/index.html.twig', [
            'totaux' => $totaux,
            'par_site' => $parSite,
            'tranches' => $stats->parTranche($scope->sites()),
            'perimetre' => $scope->sites(),
            'utilisateurs' => $stats->nombreUtilisateurs(),
        ]);
    }
}
