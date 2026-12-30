<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Campagne;
use App\Repository\RadiogrammeRepository;
use App\Services\AuditLogger;
use App\Services\BasketService;
use App\Services\CampagneSoudures;
use App\Services\SiteScope;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/**
 * Composition de la campagne : recherche de soudures, ajouts depuis le
 * panier ou la recherche, affectation et retrait.
 */
#[Route('/campagnes', name: 'app_campagne_')]
class CampagneSouduresController extends AbstractController
{
    /** Critères de recherche acceptés sur la page d'ajout de soudure. */
    private const array SEARCH_KEYS = ['tranche', 'systeme', 'visite', 'traversee', 'repere', 'iso', 'boite', 'armoire', 'etagere', 'ligne', 'bigramme', 'annee'];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BasketService $basket,
        private readonly AuditLogger $audit,
        private readonly SiteScope $scope,
        private readonly CampagneSoudures $soudures,
    ) {
    }

    /**
     * Recherche rapide de soudures à ajouter à la campagne (ajout fortuit).
     */
    #[Route('/{id}/ajouter-soudure', name: 'search_soudure', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function searchSoudure(Campagne $campagne, Request $request, RadiogrammeRepository $radiogrammeRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

        $criteria = array_filter(
            $request->query->all(),
            static fn ($valeur, $cle): bool => \is_string($valeur) && trim($valeur) !== '' && \in_array($cle, self::SEARCH_KEYS, true),
            ARRAY_FILTER_USE_BOTH
        );
        $page = max(1, $request->query->getInt('page', 1));

        $search = $criteria !== []
            ? $radiogrammeRepository->search($criteria + ['site' => $campagne->getSite()], $page)
            : ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 1];

        $presents = [];
        foreach ($campagne->getSoudures() as $s) {
            $presents[$s->getRadiogramme()->getId()] = true;
        }

        return $this->render('campagne/ajouter_soudure.html.twig', [
            'campagne' => $campagne,
            'criteria' => $criteria,
            'resultats' => $search['items'],
            'result' => $search,
            'total' => $search['total'],
            'presents' => $presents,
            'lot' => $this->soudures->lotDe($campagne, (int) $request->query->getString('lot')),
            'options' => $radiogrammeRepository->getFilterOptions($this->scope->sites()),
        ]);
    }

    /**
     * Ajoute les soudures cochées à la campagne (ajout fortuit en masse).
     * Les radiogrammes déjà présents ou d'un autre site sont ignorés.
     *
     * @psalm-suppress TaintedInput l'URL est générée en interne et ctx filtré (CWE-601)
     */
    #[IsCsrfTokenValid('campagne_add_soudures', tokenKey: '_csrf_token')]
    #[Route('/{id}/soudures/ajouter', name: 'add_soudures', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function addSoudures(Campagne $campagne, Request $request, RadiogrammeRepository $radiogrammeRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

        // Le contexte de recherche ne transporte que des filtres : charset strict.
        $ctx = (string) $request->request->get('ctx', '');
        $ctx = preg_match('/\A[a-zA-Z0-9&=_%.+\/-]*\z/', $ctx) ? $ctx : '';
        $backUrl = $this->generateUrl('app_campagne_search_soudure', ['id' => $campagne->getId()]) . ($ctx !== '' ? '?' . $ctx : '');

        $ids = array_map(static fn (mixed $valeur): int => is_scalar($valeur) ? (int) $valeur : 0, $request->request->all('radiogrammes'));
        if ($ids === []) {
            $this->addFlash('info', 'Cochez au moins une soudure.');
            return $this->redirect($backUrl);
        }

        $lot = $this->soudures->lotDe($campagne, (int) $request->request->getString('lot_id'));
        $added = $this->soudures->integrerSelection($campagne, $lot, $radiogrammeRepository->findBy(['id' => $ids]));

        if ($added === 0) {
            $this->addFlash('info', 'Toutes les soudures cochées sont déjà dans la campagne.');
        }
        if ($added > 0) {
            $this->audit->log(
                'campagne_soudure_ajoutee',
                "{$added} soudure(s) ajoutée(s) à « {$campagne->getNom()} »" . ($lot !== null ? " (lot {$lot->getEntreprise()})" : ''),
                $campagne
            );
            $this->entityManager->flush();
            $this->addFlash('success', "{$added} soudure(s) ajoutée(s) à la campagne.");
        }

        return $this->redirect($backUrl);
    }

    /**
     * Ajoute le contenu du panier à une campagne existante.
     */
    #[IsCsrfTokenValid('campagne_add_basket', tokenKey: '_csrf_token')]
    #[Route('/{id}/panier', name: 'add_basket', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function addBasket(Campagne $campagne, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

        $added = $this->soudures->integrer($campagne, $this->soudures->lotDe($campagne, (int) $request->request->getString('lot_id')), $this->basket->items());
        if ($added > 0) {
            $this->audit->log('campagne_soudure_ajoutee', "{$added} soudure(s) ajoutée(s) à « {$campagne->getNom()} »", $campagne);
        }
        $this->entityManager->flush();

        if ($added === 0) {
            $this->addFlash('info', 'Le panier est vide ou toutes les soudures sont déjà dans la campagne.');
        }
        if ($added > 0) {
            $this->basket->clear();
            $this->addFlash('success', "{$added} soudure(s) ajoutée(s) à la campagne.");
        }

        return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
    }

    /**
     * Affecte les soudures cochées à un lot (ou les remet à répartir).
     */
    #[IsCsrfTokenValid('campagne_soudures', tokenKey: '_csrf_token')]
    #[Route('/{id}/affecter', name: 'affecter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function affecter(Campagne $campagne, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

        $lot = $this->soudures->lotDe($campagne, (int) $request->request->getString('lot_id'));
        $ids = array_map(static fn (mixed $valeur): int => is_scalar($valeur) ? (int) $valeur : 0, $request->request->all('soudures'));

        $count = 0;
        foreach ($campagne->getSoudures() as $soudure) {
            if (\in_array($soudure->getId(), $ids, true)) {
                $soudure->setLot($lot);
                ++$count;
            }
        }

        if ($count === 0) {
            $this->addFlash('info', 'Cochez au moins une soudure.');
        }
        if ($count > 0) {
            $cible = $lot === null ? 'à répartir' : 'au lot ' . $lot->getEntreprise();
            $this->audit->log('campagne_soudure_affectee', "{$count} soudure(s) affectée(s) {$cible} (« {$campagne->getNom()} »)", $campagne);
            $this->entityManager->flush();
            $this->addFlash('success', "{$count} soudure(s) affectée(s) {$cible}.");
        }

        return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
    }

    #[IsCsrfTokenValid('campagne_remove_soudure', tokenKey: '_csrf_token')]
    #[Route('/{id}/soudures/{soudureId}/retirer', name: 'remove_soudure', requirements: ['id' => '\d+', 'soudureId' => '\d+'], methods: ['POST'])]
    public function removeSoudure(Campagne $campagne, int $soudureId): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

        foreach ($campagne->getSoudures() as $soudure) {
            if ($soudure->getId() === $soudureId) {
                $this->audit->log('campagne_soudure_retiree', "Soudure retirée de « {$campagne->getNom()} »", $campagne);
                $campagne->removeSoudure($soudure);
                $this->entityManager->remove($soudure);
                $this->entityManager->flush();
                $this->addFlash('success', 'Soudure retirée de la campagne.');
                break;
            }
        }

        return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
    }
}
