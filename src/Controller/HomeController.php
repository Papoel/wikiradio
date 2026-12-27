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
        \App\Repository\LotRepository $lotRepository,
        \App\Repository\ObservationRepository $observationRepository,
        \App\Services\SiteScope $scope,
    ): Response {
        $sites = $scope->sites();
        $user = $this->getUser();
        // Le responsable voit ses lots quel que soit leur site : les compteurs
        // et listes ajoutent les campagnes et emprunts de ses lots au périmètre.
        $responsable = $user instanceof \App\Entity\User && $user->isResponsable() ? $user : null;

        $empruntsEnRetard = $empruntRepository->findEnRetard($sites, $responsable);
        $campagnes = $campagneRepository->findRecent($sites);
        if ($responsable !== null) {
            $connues = array_fill_keys(array_map(static fn ($c): ?int => $c->getId(), $campagnes), true);
            foreach ($lotRepository->findForResponsable($responsable) as $lot) {
                $campagne = $lot->getCampagne();
                if (!isset($connues[$campagne->getId()])) {
                    $connues[$campagne->getId()] = true;
                    $campagnes[] = $campagne;
                }
            }
        }

        return $this->render('home/index.html.twig', [
            'totalRadiogrammes' => $radiogrammeRepository->countByCriteria([], $sites),
            'boitesSorties' => $boiteRepository->countByStatut(\App\Entity\Boite::STATUT_SORTIE, $sites),
            'empruntsEnRetard' => count($empruntsEnRetard),
            // Une campagne compte tant qu'elle n'est pas terminée : un
            // brouillon avec des sorties déclarées est déjà actif en pratique.
            'campagnesEnCours' => count(array_filter($campagnes, static fn ($c) => $c->getStatut() !== \App\Entity\Campagne::STATUT_TERMINEE)),
            'retards' => array_slice($empruntsEnRetard, 0, 8),
            'derniersEmprunts' => array_slice($empruntRepository->findEnCours($sites, $responsable), 0, 8),
            'observations' => $observationRepository->countParStatut($sites),
        ]);
    }
}
