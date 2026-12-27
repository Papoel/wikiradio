<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\CampagneSoudure;
use App\Entity\Lot;
use App\Entity\User;
use App\Repository\LotRepository;
use App\Services\AuditLogger;
use App\Services\BasketService;
use App\Services\SiteScope;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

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
        if (!$this->peutGerer($lot)) {
            throw $this->createAccessDeniedException('Ce lot ne relève pas de votre responsabilité.');
        }
        // Périmètre de sites pour les admins ; le responsable est lié au lot.
        $user = $this->getUser();
        if (
            !$this->scope->autorise($lot->getCampagne()->getSite())
            && !($user instanceof User && $user->gereLot($lot))
        ) {
            $this->scope->verifier($lot->getCampagne()->getSite());
        }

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
            if ($soudure !== null) {
                if ($soudure->getLot() === null) {
                    $soudure->setLot($lot);
                    ++$added;
                } else {
                    ++$skipped;
                }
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

        if ($added > 0) {
            $this->audit->log(
                'lot_soudure_ajoutee',
                "{$added} soudure(s) ajoutée(s) au lot {$lot->getEntreprise()} (« {$campagne->getNom()} »)",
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

    #[Route('/ajouter', name: 'add', methods: ['POST'])]
    public function add(Request $request, CsrfTokenManagerInterface $csrf): Response
    {
        $this->refuseUtilisateur();

        $this->checkCsrf($request, $csrf, 'panier_add');

        $ids = array_map('intval', (array) $request->request->all('radiogrammes'));
        $added = $ids !== [] ? $this->basket->add($ids) : 0;

        if ($added > 0) {
            $this->addFlash('success', "{$added} radiogramme(s) ajouté(s) au panier.");
        } else {
            $this->addFlash('info', 'Aucun nouveau radiogramme ajouté (déjà dans le panier ou aucune sélection).');
        }

        return $this->redirectToRefererOr($request, 'app_radiogramme_index');
    }

    #[Route('/retirer/{id}', name: 'remove', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function remove(int $id, Request $request, CsrfTokenManagerInterface $csrf): Response
    {
        $this->refuseUtilisateur();

        $this->checkCsrf($request, $csrf, 'panier_remove');
        $this->basket->remove($id);

        return $this->redirectToRefererOr($request, 'app_panier_index');
    }

    #[Route('/vider', name: 'clear', methods: ['POST'])]
    public function clear(Request $request, CsrfTokenManagerInterface $csrf): Response
    {
        $this->refuseUtilisateur();

        $this->checkCsrf($request, $csrf, 'panier_clear');
        $this->basket->clear();
        $this->addFlash('success', 'Panier vidé.');

        return $this->redirectToRoute('app_panier_index');
    }

    /**
     * Lots qu'un admin peut alimenter depuis le panier : tous les lots des
     * campagnes dans son périmètre.
     *
     * @return Lot[]
     */
    private function refuseUtilisateur(): void
    {
        // Le panier ne sert qu'à alimenter campagnes et lots : admins et responsables.
        $user = $this->getUser();
        if (!$this->isGranted('ROLE_ADMIN') && !($user instanceof User && $user->isResponsable())) {
            throw $this->createAccessDeniedException('Le panier est réservé aux admins de site et aux responsables.');
        }
    }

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

    private function peutGerer(Lot $lot): bool
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return true;
        }
        $user = $this->getUser();

        return $user instanceof User && $user->gereLot($lot);
    }

    private function checkCsrf(Request $request, CsrfTokenManagerInterface $csrf, string $id): void
    {
        if (!$csrf->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken($id, (string) $request->request->get('_csrf_token')))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }

    private function redirectToRefererOr(Request $request, string $route): Response
    {
        $referer = $request->headers->get('referer');
        if ($referer !== null && str_starts_with($referer, $request->getSchemeAndHttpHost())) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute($route);
    }
}
