<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\RadiogrammeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\BoiteRepository;
use App\Repository\EmpruntRepository;
use App\Repository\CampagneRepository;
use App\Repository\LotRepository;
use App\Repository\ObservationRepository;
use App\Services\SiteScope;
use App\Entity\User;
use App\Entity\Boite;
use App\Entity\Campagne;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        RadiogrammeRepository $radiogrammeRepository,
        BoiteRepository $boiteRepository,
        EmpruntRepository $empruntRepository,
        CampagneRepository $campagneRepository,
        LotRepository $lotRepository,
        ObservationRepository $observationRepository,
        SiteScope $scope,
    ): Response {
        $sites = $scope->sites();
        $user = $this->getUser();
        // Le responsable voit ses lots quel que soit leur site : les compteurs
        // et listes ajoutent les campagnes et emprunts de ses lots au périmètre.
        $responsable = $user instanceof User && $user->isResponsable() ? $user : null;

        $empruntsEnRetard = $empruntRepository->findEnRetard($sites, $responsable);
        $campagnes = $campagneRepository->findRecent($sites);
        if ($responsable !== null) {
            $connues = array_fill_keys(array_map(static fn ($campagne): ?int => $campagne->getId(), $campagnes), true);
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
            'boitesSorties' => $boiteRepository->countByStatut(Boite::STATUT_SORTIE, $sites),
            'empruntsEnRetard' => count($empruntsEnRetard),
            // Une campagne compte tant qu'elle n'est pas terminée : un
            // brouillon avec des sorties déclarées est déjà actif en pratique.
            'campagnesEnCours' => count(array_filter($campagnes, static fn (Campagne $campagne) => $campagne->getStatut() !== Campagne::STATUT_TERMINEE)),
            'retards' => array_slice($empruntsEnRetard, 0, 8),
            'derniersEmprunts' => array_slice($empruntRepository->findEnCours($sites, $responsable), 0, 8),
            'observations' => $observationRepository->countParStatut($sites),
        ]);
    }
}
