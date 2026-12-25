<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Campagne;
use App\Entity\CampagneSoudure;
use App\Entity\Lot;
use App\Repository\CampagneRepository;
use App\Repository\RadiogrammeRepository;
use App\Services\BasketService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/campagnes', name: 'app_campagne_')]
class CampagneController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BasketService $basket,
        private readonly CsrfTokenManagerInterface $csrf,
        private readonly \App\Services\AuditLogger $audit,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(CampagneRepository $repository): Response
    {
        return $this->render('campagne/index.html.twig', [
            'campagnes' => $repository->findRecent(),
        ]);
    }

    #[Route('/nouvelle', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, RadiogrammeRepository $radiogrammeRepository): Response
    {
        $campagne = new Campagne();

        if ($request->isMethod('POST')) {
            $this->checkCsrf($request, 'campagne_new');
            $this->hydrateCampagne($campagne, $request);
            $campagne->setCreatedBy($this->getUser());

            if ($campagne->getNom() === '' || $campagne->getSite() === '') {
                $this->addFlash('error', 'Le nom et le site sont obligatoires.');
            } else {
                $this->attachBasketItems($campagne);
                $this->entityManager->persist($campagne);
                $this->audit->log('campagne_creee', "Campagne « {$campagne->getNom()} » créée ({$campagne->getSouduresCount()} soudures)", $campagne);
                $this->entityManager->flush();
                $this->basket->clear();

                $this->addFlash('success', "Campagne « {$campagne->getNom()} » créée avec {$campagne->getSouduresCount()} soudure(s).");

                return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
            }
        }

        return $this->render('campagne/new.html.twig', [
            'campagne' => $campagne,
            'basketCount' => $this->basket->count(),
            'sites' => $radiogrammeRepository->getFilterOptions()['sites'],
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Campagne $campagne, \App\Repository\BoiteRepository $boiteRepository): Response
    {
        return $this->render('campagne/show.html.twig', [
            'campagne' => $campagne,
            'basketCount' => $this->basket->count(),
            'boitesSorties' => $boiteRepository->findSorties($campagne->getSite(), $campagne->getSoudures()),
        ]);
    }

    #[Route('/{id}/modifier', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Campagne $campagne, Request $request, RadiogrammeRepository $radiogrammeRepository): Response
    {
        if ($request->isMethod('POST')) {
            $this->checkCsrf($request, 'campagne_edit');
            $this->hydrateCampagne($campagne, $request);

            $lotsHorsPeriode = $campagne->getLots()->filter(
                static fn (Lot $lot): bool => $campagne->getDateFin() !== null && $lot->getDateRetourPrevue() > $campagne->getDateFin()
            );

            if ($campagne->getNom() === '' || $campagne->getSite() === '') {
                $this->addFlash('error', 'Le nom et le site sont obligatoires.');
            } elseif (!$lotsHorsPeriode->isEmpty()) {
                $this->addFlash('error', 'La date de fin précède la date limite de ces lots : ' . implode(', ', $lotsHorsPeriode->map(static fn (Lot $lot): string => $lot->getEntreprise())->toArray()) . '.');
            } else {
                $this->audit->log('campagne_modifiee', "Campagne « {$campagne->getNom()} » modifiée", $campagne);
                $this->entityManager->flush();
                $this->addFlash('success', 'Campagne mise à jour.');

                return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
            }
        }

        return $this->render('campagne/edit.html.twig', [
            'campagne' => $campagne,
            'sites' => $radiogrammeRepository->getFilterOptions()['sites'],
        ]);
    }

    #[Route('/{id}/supprimer', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Campagne $campagne, Request $request): Response
    {
        $this->checkCsrf($request, 'campagne_delete');

        $emprunts = $this->entityManager->getRepository(\App\Entity\Emprunt::class);
        if ($emprunts->count(['campagne' => $campagne, 'dateRetourEffective' => null]) > 0) {
            $this->addFlash('error', 'Cette campagne a des boîtes sorties : enregistrez leur retour avant de la supprimer.');

            return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
        }

        $empruntsLies = 0;
        foreach ($emprunts->findBy(['campagne' => $campagne]) as $emprunt) {
            $emprunt->setCampagne(null)->setLot(null);
            ++$empruntsLies;
        }

        $this->audit->log(
            'campagne_supprimee',
            "Campagne « {$campagne->getNom()} » supprimée ({$campagne->getSouduresCount()} soudures, {$empruntsLies} emprunt(s) détaché(s))",
            $campagne
        );
        $this->entityManager->remove($campagne);
        $this->entityManager->flush();

        $this->addFlash('success', "Campagne « {$campagne->getNom()} » supprimée.");

        return $this->redirectToRoute('app_campagne_index');
    }

    /**
     * Ajoute le contenu du panier à une campagne existante.
     */
    #[Route('/{id}/panier', name: 'add_basket', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function addBasket(Campagne $campagne, Request $request): Response
    {
        $this->checkCsrf($request, 'campagne_add_basket');

        $added = $this->attachBasketItems($campagne, $this->findLot($campagne, (int) $request->request->getString('lot_id')));
        if ($added > 0) {
            $this->audit->log('campagne_soudure_ajoutee', "{$added} soudure(s) ajoutée(s) à « {$campagne->getNom()} »", $campagne);
        }
        $this->entityManager->flush();

        if ($added > 0) {
            $this->basket->clear();
            $this->addFlash('success', "{$added} soudure(s) ajoutée(s) à la campagne.");
        } else {
            $this->addFlash('info', 'Le panier est vide ou toutes les soudures sont déjà dans la campagne.');
        }

        return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
    }

    /**
     * Recherche rapide de soudures à ajouter à la campagne (ajout fortuit).
     */
    #[Route('/{id}/ajouter-soudure', name: 'search_soudure', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function searchSoudure(Campagne $campagne, Request $request, RadiogrammeRepository $radiogrammeRepository): Response
    {
        $criteria = array_filter(
            $request->query->all(),
            static fn ($v, $k): bool => \is_string($v) && trim($v) !== '' && \in_array($k, self::SEARCH_KEYS, true),
            ARRAY_FILTER_USE_BOTH
        );
        $criteria['site'] = $campagne->getSite();

        $search = $criteria !== ['site' => $campagne->getSite()]
            ? $radiogrammeRepository->search($criteria, 1)
            : ['items' => [], 'total' => 0];

        $presents = [];
        foreach ($campagne->getSoudures() as $s) {
            $presents[$s->getRadiogramme()->getId()] = true;
        }

        return $this->render('campagne/ajouter_soudure.html.twig', [
            'campagne' => $campagne,
            'criteria' => $criteria,
            'resultats' => \array_slice($search['items'], 0, 50),
            'total' => $search['total'],
            'presents' => $presents,
            'lot' => $this->findLot($campagne, (int) $request->query->getString('lot')),
            'options' => $radiogrammeRepository->getFilterOptions(),
        ]);
    }

    /**
     * Ajoute une soudure identifiée à la campagne (ajout fortuit).
     */
    #[Route('/{id}/soudures/{radiogrammeId}/ajouter', name: 'add_soudure', requirements: ['id' => '\d+', 'radiogrammeId' => '\d+'], methods: ['POST'])]
    public function addSoudure(Campagne $campagne, int $radiogrammeId, Request $request, RadiogrammeRepository $radiogrammeRepository): Response
    {
        $this->checkCsrf($request, 'campagne_add_soudure');

        $radiogramme = $radiogrammeRepository->find($radiogrammeId);
        if ($radiogramme === null) {
            throw $this->createNotFoundException('Radiogramme introuvable.');
        }

        $ctx = (string) $request->request->get('ctx', '');
        $backUrl = $this->generateUrl('app_campagne_search_soudure', ['id' => $campagne->getId()]) . ($ctx !== '' ? '?' . $ctx : '');

        foreach ($campagne->getSoudures() as $s) {
            if ($s->getRadiogramme()->getId() === $radiogrammeId) {
                $this->addFlash('info', 'Cette soudure est déjà dans la campagne.');
                return $this->redirect($backUrl);
            }
        }

        $campagne->addSoudure(
            (new CampagneSoudure())
                ->setRadiogramme($radiogramme)
                ->setLot($this->findLot($campagne, (int) $request->request->getString('lot_id')))
                ->setPosition($campagne->getNextPosition())
        );
        $this->audit->log(
            'campagne_soudure_ajoutee',
            "Soudure {$radiogramme->getRepere()} ajoutée à « {$campagne->getNom()} »",
            $campagne
        );
        $this->entityManager->flush();
        $this->addFlash('success', "Soudure {$radiogramme->getRepere()} ajoutée à la campagne.");

        return $this->redirect($backUrl);
    }

    /**
     * Affecte les soudures cochées à un lot (ou les remet à répartir).
     */
    #[IsCsrfTokenValid('campagne_affecter', tokenKey: '_csrf_token')]
    #[Route('/{id}/affecter', name: 'affecter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function affecter(Campagne $campagne, Request $request): Response
    {
        $lot = $this->findLot($campagne, (int) $request->request->getString('lot_id'));
        $ids = array_map('intval', $request->request->all('soudures'));

        $count = 0;
        foreach ($campagne->getSoudures() as $soudure) {
            if (\in_array($soudure->getId(), $ids, true)) {
                $soudure->setLot($lot);
                ++$count;
            }
        }

        if ($count === 0) {
            $this->addFlash('info', 'Cochez au moins une soudure.');
        } else {
            $cible = $lot === null ? 'à répartir' : 'au lot ' . $lot->getEntreprise();
            $this->audit->log('campagne_soudure_affectee', "{$count} soudure(s) affectée(s) {$cible} (« {$campagne->getNom()} »)", $campagne);
            $this->entityManager->flush();
            $this->addFlash('success', "{$count} soudure(s) affectée(s) {$cible}.");
        }

        return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
    }

    #[Route('/{id}/soudures/{soudureId}/retirer', name: 'remove_soudure', requirements: ['id' => '\d+', 'soudureId' => '\d+'], methods: ['POST'])]
    public function removeSoudure(Campagne $campagne, int $soudureId, Request $request): Response
    {
        $this->checkCsrf($request, 'campagne_remove_soudure');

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

    #[Route('/{id}/statut', name: 'statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function changeStatut(Campagne $campagne, Request $request): Response
    {
        $this->checkCsrf($request, 'campagne_statut');

        $statut = (string) $request->request->get('statut');
        if (!in_array($statut, Campagne::STATUTS, true)) {
            throw $this->createNotFoundException('Statut inconnu.');
        }

        $campagne->setStatut($statut);
        $this->audit->log('campagne_statut', "Campagne « {$campagne->getNom()} » → {$campagne->getStatutLabel()}", $campagne);
        $this->entityManager->flush();
        $this->addFlash('success', 'Statut de la campagne mis à jour : ' . $campagne->getStatutLabel());

        return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
    }

    /**
     * Critères de recherche acceptés sur la page d'ajout de soudure.
     */
    private const array SEARCH_KEYS = ['tranche', 'systeme', 'visite', 'traversee', 'repere', 'iso', 'boite', 'armoire', 'etagere', 'ligne', 'bigramme', 'annee'];

    private function hydrateCampagne(Campagne $campagne, Request $request): void
    {
        $campagne->setNom(trim((string) $request->request->get('nom')));
        $campagne->setSite(trim((string) $request->request->get('site')));

        $toDate = static fn (string $v): ?\DateTimeImmutable => trim($v) !== '' ? new \DateTimeImmutable(trim($v)) : null;
        $campagne->setDateDebut($toDate((string) $request->request->get('date_debut')));
        $campagne->setDateFin($toDate((string) $request->request->get('date_fin')));
    }

    /**
     * Rattache les soudures du panier à la campagne (hors doublons déjà présents).
     *
     * @return int nombre de soudures réellement ajoutées
     */
    private function attachBasketItems(Campagne $campagne, ?Lot $lot = null): int
    {
        $existing = [];
        foreach ($campagne->getSoudures() as $soudure) {
            $existing[$soudure->getRadiogramme()->getId()] = true;
        }

        $added = 0;
        foreach ($this->basket->items() as $radiogramme) {
            if (isset($existing[$radiogramme->getId()])) {
                continue;
            }
            $item = (new CampagneSoudure())
                ->setRadiogramme($radiogramme)
                ->setLot($lot)
                ->setPosition($campagne->getNextPosition());
            $campagne->addSoudure($item);
            $existing[$radiogramme->getId()] = true;
            ++$added;
        }

        return $added;
    }

    private function findLot(Campagne $campagne, int $lotId): ?Lot
    {
        return $campagne->getLots()->findFirst(static fn (int $k, Lot $lot): bool => $lot->getId() === $lotId);
    }

    private function checkCsrf(Request $request, string $id): void
    {
        if (!$this->csrf->isTokenValid(new CsrfToken($id, (string) $request->request->get('_csrf_token')))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
