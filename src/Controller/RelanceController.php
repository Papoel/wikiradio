<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Emprunt;
use App\Entity\Lot;
use App\Entity\Relance;
use App\Repository\LotRepository;
use App\Repository\RelanceRepository;
use App\Services\AuditLogger;
use App\Services\RelanceService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/relances', name: 'app_relance_')]
class RelanceController extends AbstractController
{
    public function __construct(
        private readonly RelanceService $relances,
        private readonly AuditLogger $audit,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(RelanceRepository $repository, LotRepository $lots): Response
    {
        return $this->render('relance/index.html.twig', [
            'lignes' => $this->relances->suivi(new \DateTimeImmutable('today')),
            'historique' => $repository->findBy([], ['sentAt' => 'DESC'], 50),
            'lotsSansSortie' => array_filter(
                $lots->findBy([], ['dateRetourPrevue' => 'ASC']),
                static fn (Lot $lot): bool => $lot->getEmpruntsEnCours() === []
            ),
        ]);
    }

    #[IsCsrfTokenValid('relance', tokenKey: '_csrf_token')]
    #[Route('/lots/{id}', name: 'lot', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function lot(Lot $lot, Request $request): Response
    {
        $relance = $lot->getResponsableEmail() === null ? null : $this->relances->relancerLot($lot, new \DateTimeImmutable('today'));
        $this->confirmer($relance, $lot);

        return match ($request->request->getString('retour')) {
            'relances' => $this->redirectToRoute('app_relance_index'),
            'campagne' => $this->redirectToRoute('app_campagne_show', ['id' => $lot->getCampagne()->getId()]),
            default => $this->redirectToRoute('app_lot_show', ['id' => $lot->getId()]),
        };
    }

    #[IsCsrfTokenValid('relance', tokenKey: '_csrf_token')]
    #[Route('/emprunts/{id}', name: 'emprunt', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function emprunt(Emprunt $emprunt): Response
    {
        $this->confirmer($this->relances->relancerEmprunt($emprunt, new \DateTimeImmutable('today')), $emprunt->getBoite());

        return $this->redirectToRoute('app_relance_index');
    }

    private function confirmer(?Relance $relance, object $objet): void
    {
        if ($relance === null) {
            $this->addFlash('error', 'Aucune relance envoyée : il faut une boîte sortie et un e-mail de destinataire.');

            return;
        }

        $this->audit->log('lot_restitution_demandee', "Relance envoyée à {$relance->getDestinataires()} : {$relance->getSujet()}", $objet);
        $this->entityManager->flush();
        $this->addFlash('success', 'Relance envoyée à ' . $relance->getDestinataires() . '.');
    }
}
