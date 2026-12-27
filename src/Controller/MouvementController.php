<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\MouvementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/mouvements', name: 'app_mouvement_')]
#[IsGranted('ROLE_SUPER_ADMIN')]
class MouvementController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(MouvementRepository $repository): Response
    {
        return $this->render('mouvement/index.html.twig', [
            'mouvements' => $repository->findRecent(200),
        ]);
    }
}
