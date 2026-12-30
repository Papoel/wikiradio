<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Emprunt;
use App\Entity\Lot;
use App\Entity\Relance;
use App\Entity\User;
use App\Repository\LotRepository;
use App\Repository\RelanceRepository;
use App\Services\AuditLogger;
use App\Services\RelanceService;
use App\Services\SiteScope;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use DateTimeImmutable;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) couche de composition : orchestre les services du domaine
 */
#[Route('/relances', name: 'app_relance_')]
class RelanceController extends AbstractController
{
    public function __construct(
        private readonly RelanceService $relances,
        private readonly AuditLogger $audit,
        private readonly EntityManagerInterface $entityManager,
        private readonly SiteScope $scope,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(RelanceRepository $repository, LotRepository $lots): Response
    {
        $sites = $this->scope->sites();
        $user = $this->getUser();
        $estResponsable = $user instanceof User && $user->isResponsable();

        // Un responsable suit ses lots même hors de ses sites : le suivi est
        // calculé sans périmètre puis réduit à ses lots par lignesPourResponsable.
        $lignes = $this->relances->suivi(new DateTimeImmutable('today'), $estResponsable ? null : $sites);
        $lotsSansSortie = array_values(array_filter(
            $lots->findBy([], ['dateRetourPrevue' => 'ASC']),
            fn (Lot $lot): bool => $lot->getEmpruntsEnCours() === []
                && ($estResponsable ? $user->gereLot($lot) : $this->scope->autorise($lot->getCampagne()->getSite()))
        ));

        // Un responsable ne voit que le suivi et l'historique de ses lots.
        if ($estResponsable) {
            $lignes = $this->lignesPourResponsable($lignes, $user);
        }
        $historique = $estResponsable
            ? $repository->findForDestinataire($user->getEmail())
            : $repository->findBy([], ['sentAt' => 'DESC'], 50);

        return $this->render('relance/index.html.twig', [
            'lignes' => $lignes,
            'historique' => $historique,
            'lotsSansSortie' => $lotsSansSortie,
        ]);
    }

    #[IsCsrfTokenValid('relance', tokenKey: '_csrf_token')]
    #[Route('/lots/{id}', name: 'lot', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function lot(Lot $lot, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($lot->getCampagne()->getSite());
        $relance = $lot->getResponsableEmail() === null ? null : $this->relances->relancerLot($lot, new DateTimeImmutable('today'));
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
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($emprunt->getBoite()->getSite());

        $this->confirmer($this->relances->relancerEmprunt($emprunt, new DateTimeImmutable('today')), $emprunt->getBoite());

        return $this->redirectToRoute('app_relance_index');
    }

    /**
     * Suivi limité au responsable : ses lots, ou un emprunt hors lot dont il
     * est le destinataire.
     *
     * @param list<array{lot: ?Lot, emprunts: list<Emprunt>, destinataires: list<string>}> $lignes
     *
     * @return list<array{lot: ?Lot, emprunts: list<Emprunt>, destinataires: list<string>}>
     */
    private function lignesPourResponsable(array $lignes, User $user): array
    {
        $email = mb_strtolower($user->getEmail());

        return array_values(array_filter(
            $lignes,
            static fn (array $ligne): bool => $ligne['lot'] !== null
                ? $user->gereLot($ligne['lot'])
                : \in_array($email, array_map('mb_strtolower', $ligne['destinataires']), true)
        ));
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
