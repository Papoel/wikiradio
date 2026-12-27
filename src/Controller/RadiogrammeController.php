<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Radiogramme;
use App\Repository\BoiteRepository;
use App\Repository\RadiogrammeRepository;
use App\Services\SiteScope;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/radiogrammes', name: 'app_radiogramme_')]
class RadiogrammeController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, RadiogrammeRepository $repository, SiteScope $scope): Response
    {
        $criteria = array_filter(
            $request->query->all(),
            static fn ($value, $key): bool => is_string($value) && $value !== '' && is_string($key) && $key !== 'page',
            ARRAY_FILTER_USE_BOTH
        );

        $page = max(1, (int) $request->query->get('page', 1));
        $sites = $scope->sites();
        $result = $repository->search($criteria, $page, $sites);

        return $this->render('radiogramme/index.html.twig', [
            'result' => $result,
            'criteria' => $criteria,
            'options' => $repository->getFilterOptions($sites),
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Radiogramme $radiogramme, BoiteRepository $boites, SiteScope $scope): Response
    {
        $scope->verifier($radiogramme->getSite());

        return $this->render('radiogramme/show.html.twig', [
            'radiogramme' => $radiogramme,
            'boite' => $radiogramme->getBoite() === null ? null : $boites->findOneBy(['site' => $radiogramme->getSite(), 'numero' => trim($radiogramme->getBoite())]),
        ]);
    }
}
