<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\CampagneSoudure;
use App\Entity\Lot;
use App\Entity\User;
use App\Repository\LotRepository;
use App\Services\AuditLogger;
use App\Security\Voter\LotVoter;
use App\Services\BasketService;
use App\Services\SiteScope;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) couche de composition : orchestre les services du domaine
 */
#[Route('/panier', name: 'app_panier_')]
class PanierController extends AbstractController
{
    public function __construct(
        private readonly BasketService $basket,
        private readonly SiteScope $scope,
        private readonly EntityManagerInterface $entityManager,
        private readonly AuditLogger $audit,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(LotRepository $lotRepository): Response
    {
        $this->refuseUtilisateur();

        $user = $this->getUser();
        $isResponsable = $user instanceof User && $user->isResponsable();

        // Lots a panier may feed: the responsable's own lots, or every lot in
        // scope for an admin. Plain users keep the campagne flow only.
        $lots = match (true) {
            $isResponsable => $lotRepository->findForResponsable($user),
            $this->isGranted('ROLE_ADMIN') => $this->lotsDansPerimetre($lotRepository),
            default => [],
        };

        return $this->render('panier/index.html.twig', [
            'items' => $this->basket->items(),
            'lots' => $lots,
            'responsable' => $isResponsable,
        ]);
    }

    /**
     * Affecte le contenu du panier à un lot : les soudures nouvelles sont
     * rattachées à la campagne du lot, celles déjà à répartir sont réaffectées.
     */
    #[IsCsrfTokenValid('panier_vers_lot', tokenKey: '_csrf_token')]
    #[Route('/vers-lot', name: 'vers_lot', methods: ['POST'])]
    public function versLot(Request $request, LotRepository $lotRepository): Response
    {
        $this->refuseUtilisateur();

        $lot = $lotRepository->find((int) $request->request->getString('lot_id'));
        if ($lot === null) {
            throw $this->createNotFoundException('Lot introuvable.');
        }
        $this->denyAccessUnlessGranted(LotVoter::GERER, $lot, 'Ce lot ne relève pas de votre responsabilité.');
        $this->denyAccessUnlessGranted(LotVoter::VOIR, $lot);

        [$added, $skipped] = $this->integrerDansLot($lot);

        if ($added > 0) {
            $this->audit->log(
                'lot_soudure_ajoutee',
                "{$added} soudure(s) ajoutée(s) au lot {$lot->getEntreprise()} (« {$lot->getCampagne()->getNom()} »)",
                $lot
            );
            $this->entityManager->flush();
            $this->basket->clear();
        }

        $this->addFlash(
            $added > 0 ? 'success' : 'info',
            "{$added} soudure(s) ajoutée(s) au lot {$lot->getEntreprise()}."
                . ($skipped > 0 ? " {$skipped} déjà affectée(s) à un autre lot ignorée(s)." : '')
        );

        return $this->redirectToRoute('app_lot_show', ['id' => $lot->getId()]);
    }

    #[IsCsrfTokenValid('panier_add', tokenKey: '_csrf_token')]
    #[Route('/ajouter', name: 'add', methods: ['POST'])]
    public function add(Request $request): Response
    {
        $this->refuseUtilisateur();

        $ids = array_map(static fn (mixed $valeur): int => is_scalar($valeur) ? (int) $valeur : 0, (array) $request->request->all('radiogrammes'));
        $added = $ids !== [] ? $this->basket->add($ids) : 0;

        if ($added === 0) {
            $this->addFlash('info', 'Aucun nouveau radiogramme ajouté (déjà dans le panier ou aucune sélection).');
        }
        if ($added > 0) {
            $this->addFlash('success', "{$added} radiogramme(s) ajouté(s) au panier.");
        }

        return $this->redirectToRefererOr($request, 'app_radiogramme_index');
    }

    #[IsCsrfTokenValid('panier_remove', tokenKey: '_csrf_token')]
    #[Route('/retirer/{id}', name: 'remove', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function remove(int $id, Request $request): Response
    {
        $this->refuseUtilisateur();
        $this->basket->remove($id);

        return $this->redirectToRefererOr($request, 'app_panier_index');
    }

    #[IsCsrfTokenValid('panier_clear', tokenKey: '_csrf_token')]
    #[Route('/vider', name: 'clear', methods: ['POST'])]
    public function clear(): Response
    {
        $this->refuseUtilisateur();
        $this->basket->clear();
        $this->addFlash('success', 'Panier vidé.');

        return $this->redirectToRoute('app_panier_index');
    }

    /**
     * Verse les radiogrammes du panier dans le lot : réutilise les soudures
     * « à répartir » de la campagne, ignore les autres sites et les soudures
     * déjà affectées à un lot.
     *
     * @return array{0: int, 1: int} [ajoutées, ignorées]
     */
    private function integrerDansLot(Lot $lot): array
    {
        $campagne = $lot->getCampagne();
        $existing = [];
        foreach ($campagne->getSoudures() as $s) {
            $existing[$s->getRadiogramme()->getId()] = $s;
        }

        $added = 0;
        $skipped = 0;
        foreach ($this->basket->items() as $radiogramme) {
            // Un lot n'accueille que des soudures du site de sa campagne.
            if ($radiogramme->getSite() !== $campagne->getSite()) {
                ++$skipped;
                continue;
            }
            $soudure = $existing[$radiogramme->getId()] ?? null;
            if ($soudure !== null && $soudure->getLot() !== null) {
                ++$skipped;
                continue;
            }
            if ($soudure !== null) {
                $soudure->setLot($lot);
                ++$added;
                continue;
            }
            $campagne->addSoudure(
                (new CampagneSoudure())
                    ->setRadiogramme($radiogramme)
                    ->setLot($lot)
                    ->setPosition($campagne->getNextPosition())
            );
            ++$added;
        }

        return [$added, $skipped];
    }

    private function refuseUtilisateur(): void
    {
        // Le panier ne sert qu'à alimenter campagnes et lots : admins et responsables.
        $user = $this->getUser();
        if (!$this->isGranted('ROLE_ADMIN') && !($user instanceof User && $user->isResponsable())) {
            throw $this->createAccessDeniedException('Le panier est réservé aux admins de site et aux responsables.');
        }
    }

    /**
     * Lots qu'un admin peut alimenter depuis le panier : tous les lots des
     * campagnes dans son périmètre.
     *
     * @return Lot[]
     */
    private function lotsDansPerimetre(LotRepository $lotRepository): array
    {
        $sites = $this->scope->sites();
        if ($sites === []) {
            return [];
        }
        if ($sites === null) {
            return $lotRepository->findBy([], ['id' => 'ASC']);
        }

        $lots = [];
        foreach ($sites as $site) {
            foreach ($lotRepository->findForSite($site) as $lot) {
                $lots[$lot->getId()] = $lot;
            }
        }

        return array_values($lots);
    }

    /**
     * @psalm-suppress TaintedInput l'hôte du referer est vérifié identique à la requête (CWE-601)
     */
    private function redirectToRefererOr(Request $request, string $route): Response
    {
        $referer = $request->headers->get('referer');
        if ($referer !== null && str_starts_with($referer, $request->getSchemeAndHttpHost())) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute($route);
    }
}
