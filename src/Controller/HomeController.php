<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\RadiogrammeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        RadiogrammeRepository $radiogrammeRepository,
        \App\Repository\BoiteRepository $boiteRepository,
        \App\Repository\EmpruntRepository $empruntRepository,
        \App\Repository\CampagneRepository $campagneRepository,
    ): Response {
        $empruntsEnRetard = $empruntRepository->findEnRetard();

        return $this->render('home/index.html.twig', [
            'totalRadiogrammes' => $radiogrammeRepository->count([]),
            'boitesSorties' => $boiteRepository->countByStatut(\App\Entity\Boite::STATUT_SORTIE),
            'empruntsEnRetard' => count($empruntsEnRetard),
            'campagnesEnCours' => $campagneRepository->count(['statut' => \App\Entity\Campagne::STATUT_EN_COURS]),
            'retards' => array_slice($empruntsEnRetard, 0, 8),
            'derniersEmprunts' => array_slice($empruntRepository->findEnCours(), 0, 8),
        ]);
    }
}
