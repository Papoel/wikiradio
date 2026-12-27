<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Boite;
use App\Entity\Campagne;
use App\Entity\CampagneSoudure;
use App\Entity\Emprunt;
use App\Entity\Lot;
use App\Entity\User;
use App\Repository\BoiteRepository;
use App\Repository\CampagneRepository;
use App\Repository\RadiogrammeRepository;
use App\Services\BasketService;
use App\Services\SiteScope;
use App\Services\SortieMailer;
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
        private readonly SiteScope $scope,
        private readonly SortieMailer $sortieMailer,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(CampagneRepository $repository, \App\Repository\LotRepository $lots): Response
    {
        $campagnes = $repository->findRecent($this->scope->sites());
        // Un responsable voit aussi les campagnes qui contiennent un de ses
        // lots, même hors des sites de son périmètre.
        $user = $this->getUser();
        if ($user instanceof User && $user->isResponsable()) {
            $connues = array_fill_keys(array_map(
                static fn (Campagne $c): ?int => $c->getId(),
                $campagnes
            ), true);
            foreach ($lots->findForResponsable($user) as $lot) {
                $campagne = $lot->getCampagne();
                if (!isset($connues[$campagne->getId()])) {
                    $connues[$campagne->getId()] = true;
                    $campagnes[] = $campagne;
                }
            }
        }

        return $this->render('campagne/index.html.twig', ['campagnes' => $campagnes]);
    }

    #[Route('/nouvelle', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, RadiogrammeRepository $radiogrammeRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $campagne = new Campagne();

        if ($request->isMethod('POST')) {
            $this->checkCsrf($request, 'campagne_new');
            $this->hydrateCampagne($campagne, $request);
            $campagne->setCreatedBy($this->getUser());

            if (!$this->scope->autorise($campagne->getSite())) {
                $this->addFlash('error', "Vous n'avez pas accès au site « {$campagne->getSite()} ».");
            } elseif ($campagne->getNom() === '' || $campagne->getSite() === '') {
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

        $perimetre = $this->scope->sites();

        return $this->render('campagne/new.html.twig', [
            'campagne' => $campagne,
            'basketCount' => $this->basket->count(),
            // Admin de site : ses sites attribués, pas ceux des radiogrammes
            // (son site peut ne contenir encore aucune soudure).
            'sites' => $perimetre ?? $radiogrammeRepository->getFilterOptions(null)['sites'],
            'siteVerrouille' => $perimetre !== null && count($perimetre) === 1 ? $perimetre[0] : null,
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Campagne $campagne, \App\Repository\BoiteRepository $boiteRepository): Response
    {
        $this->verifierAcces($campagne);

        return $this->render('campagne/show.html.twig', [
            'campagne' => $campagne,
            'basketCount' => $this->basket->count(),
            'boitesSorties' => $boiteRepository->findSorties($campagne->getSite(), $campagne->getSoudures()),
        ]);
    }

    #[Route('/{id}/modifier', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Campagne $campagne, Request $request, RadiogrammeRepository $radiogrammeRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

        if ($request->isMethod('POST')) {
            $this->checkCsrf($request, 'campagne_edit');
            $this->hydrateCampagne($campagne, $request);
            $this->scope->verifier($campagne->getSite());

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

        $perimetre = $this->scope->sites();

        return $this->render('campagne/edit.html.twig', [
            'campagne' => $campagne,
            'sites' => $perimetre ?? $radiogrammeRepository->getFilterOptions(null)['sites'],
            'siteVerrouille' => $perimetre !== null && count($perimetre) === 1 ? $perimetre[0] : null,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Campagne $campagne, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->checkCsrf($request, 'campagne_delete');
        $this->scope->verifier($campagne->getSite());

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
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->checkCsrf($request, 'campagne_add_basket');
        $this->scope->verifier($campagne->getSite());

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
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

        $criteria = array_filter(
            $request->query->all(),
            static fn ($v, $k): bool => \is_string($v) && trim($v) !== '' && \in_array($k, self::SEARCH_KEYS, true),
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
            'lot' => $this->findLot($campagne, (int) $request->query->getString('lot')),
            'options' => $radiogrammeRepository->getFilterOptions($this->scope->sites()),
        ]);
    }

    /**
     * Ajoute les soudures cochées à la campagne (ajout fortuit en masse).
     * Les radiogrammes déjà présents ou d'un autre site sont ignorés.
     */
    #[IsCsrfTokenValid('campagne_add_soudures', tokenKey: '_csrf_token')]
    #[Route('/{id}/soudures/ajouter', name: 'add_soudures', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function addSoudures(Campagne $campagne, Request $request, RadiogrammeRepository $radiogrammeRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

        $ctx = (string) $request->request->get('ctx', '');
        $backUrl = $this->generateUrl('app_campagne_search_soudure', ['id' => $campagne->getId()]) . ($ctx !== '' ? '?' . $ctx : '');

        $ids = array_map('intval', $request->request->all('radiogrammes'));
        if ($ids === []) {
            $this->addFlash('info', 'Cochez au moins une soudure.');
            return $this->redirect($backUrl);
        }

        $lot = $this->findLot($campagne, (int) $request->request->getString('lot_id'));
        $presents = [];
        foreach ($campagne->getSoudures() as $s) {
            $presents[$s->getRadiogramme()->getId()] = true;
        }

        $added = 0;
        foreach ($radiogrammeRepository->findBy(['id' => $ids]) as $radiogramme) {
            if (isset($presents[$radiogramme->getId()]) || $radiogramme->getSite() !== $campagne->getSite()) {
                continue;
            }
            $campagne->addSoudure(
                (new CampagneSoudure())
                    ->setRadiogramme($radiogramme)
                    ->setLot($lot)
                    ->setPosition($campagne->getNextPosition())
            );
            $presents[$radiogramme->getId()] = true;
            ++$added;
        }

        if ($added === 0) {
            $this->addFlash('info', 'Toutes les soudures cochées sont déjà dans la campagne.');
        } else {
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
     * Affecte les soudures cochées à un lot (ou les remet à répartir).
     */
    #[IsCsrfTokenValid('campagne_soudures', tokenKey: '_csrf_token')]
    #[Route('/{id}/affecter', name: 'affecter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function affecter(Campagne $campagne, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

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
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->checkCsrf($request, 'campagne_remove_soudure');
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

    /**
     * Déclare sorties les boîtes des soudures cochées. Chaque boîte est
     * prêtée au lot des soudures cochées qu'elle contient ; une boîte
     * commune à plusieurs lots est ignorée (à traiter en fiche boîte).
     */
    #[IsCsrfTokenValid('campagne_soudures', tokenKey: '_csrf_token')]
    #[Route('/{id}/soudures/sortir', name: 'soudures_sortir', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function sortirSoudures(Campagne $campagne, Request $request, BoiteRepository $boiteRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

        $saisie = trim($request->request->getString('date'));
        $dateSortie = $saisie !== '' ? new \DateTimeImmutable($saisie) : new \DateTimeImmutable('today');
        $commentaire = trim($request->request->getString('commentaire')) ?: null;

        $sorties = 0;
        $ignorees = [];
        $empruntsParLot = [];
        foreach ($this->boitesCochees($campagne, $request, $boiteRepository) as $numero => $groupe) {
            $boite = $groupe['boite'];
            $lot = $this->lotDesSoudures($groupe['soudures']);

            if ($boite === null) {
                $ignorees[] = "{$numero} (boîte inconnue)";
                continue;
            }
            if ($boite->getStatut() === Boite::STATUT_SORTIE) {
                $ignorees[] = "{$numero} (déjà sortie)";
                continue;
            }
            if ($lot === null) {
                $ignorees[] = "{$numero} (sans lot, ou commune à plusieurs lots)";
                continue;
            }
            $retour = $lot->getDateRetourPrevue();
            if ($retour === null) {
                $ignorees[] = "{$numero} (lot {$lot->getEntreprise()} sans date limite)";
                continue;
            }
            if ($lot->isEchu()) {
                $ignorees[] = "{$numero} (lot {$lot->getEntreprise()} échu)";
                continue;
            }

            $emprunt = (new Emprunt())
                ->setBoite($boite)
                ->setCampagne($campagne)
                ->setLot($lot)
                ->setEmprunteur($lot->getResponsableNom() ?? $lot->getEntreprise())
                ->setEntreprise($lot->getEntreprise())
                ->setEmprunteurEmail($lot->getResponsableEmail())
                ->setDateSortie($dateSortie)
                ->setDateRetourPrevue($retour)
                ->setCommentaire($commentaire)
                ->setCreatedBy($this->getUser());
            $this->entityManager->persist($emprunt);
            $boite->setStatut(Boite::STATUT_SORTIE);
            $this->audit->log(
                'emprunt_sortie',
                "Boîte {$numero} sortie pour {$lot->getEntreprise()} (campagne « {$campagne->getNom()} »)",
                $boite,
                ['campagne' => $campagne->getNom(), 'lot' => $lot->getEntreprise(), 'retour_prevu' => $retour->format('Y-m-d')]
            );
            $empruntsParLot[$lot->getId()] ??= ['lot' => $lot, 'emprunts' => [], 'retour' => $retour];
            $empruntsParLot[$lot->getId()]['emprunts'][] = $emprunt;
            ++$sorties;
        }

        if ($sorties > 0) {
            $this->entityManager->flush();
            // Un mail par lot : boîtes sorties et restantes, PDF en pièce jointe.
            foreach ($empruntsParLot as $groupe) {
                $this->sortieMailer->envoyer($groupe['lot'], $groupe['emprunts'], $groupe['retour']);
            }
        }
        $this->addFlash($sorties > 0 ? 'success' : 'info', "{$sorties} boîte(s) sortie(s)."
            . ($ignorees !== [] ? ' Ignorée(s) : ' . implode(', ', $ignorees) . '.' : ''));

        return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
    }

    /**
     * Marque restituées les boîtes des soudures cochées. Une boîte détenue
     * par un lot non coché est ignorée.
     */
    #[IsCsrfTokenValid('campagne_soudures', tokenKey: '_csrf_token')]
    #[Route('/{id}/soudures/restituer', name: 'soudures_restituer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function restituerSoudures(Campagne $campagne, Request $request, BoiteRepository $boiteRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

        $saisie = trim($request->request->getString('date'));
        $dateRestitution = $saisie !== '' ? new \DateTimeImmutable($saisie) : new \DateTimeImmutable('today');

        $retournees = 0;
        $ignorees = [];
        foreach ($this->boitesCochees($campagne, $request, $boiteRepository) as $numero => $groupe) {
            $boite = $groupe['boite'];
            if ($boite === null) {
                $ignorees[] = "{$numero} (boîte inconnue)";
                continue;
            }
            $emprunt = $boite->getEmpruntEnCours();
            if ($emprunt === null) {
                $ignorees[] = "{$numero} (aux archives)";
                continue;
            }
            $lots = $this->lotsDesSoudures($groupe['soudures']);
            if ($emprunt->getLot() !== null && !isset($lots[$emprunt->getLot()->getId()])) {
                $ignorees[] = "{$numero} (détenue par {$emprunt->getLot()->getEntreprise()})";
                continue;
            }

            $emprunt->setDateRetourEffective($dateRestitution);
            $boite->setStatut(Boite::STATUT_DISPONIBLE);
            $this->audit->log(
                'emprunt_retour',
                "Boîte {$numero} retournée (campagne « {$campagne->getNom()} »)",
                $boite,
                ['campagne' => $campagne->getNom()]
            );
            ++$retournees;
        }

        if ($retournees > 0) {
            $this->entityManager->flush();
        }
        $this->addFlash($retournees > 0 ? 'success' : 'info', "{$retournees} boîte(s) marquée(s) restituée(s)."
            . ($ignorees !== [] ? ' Ignorée(s) : ' . implode(', ', $ignorees) . '.' : ''));

        return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
    }

    #[Route('/{id}/statut', name: 'statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function changeStatut(Campagne $campagne, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->checkCsrf($request, 'campagne_statut');
        $this->scope->verifier($campagne->getSite());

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

    /**
     * Lecture de la campagne : périmètre de sites, ou responsable d'un de
     * ses lots (un lot peut être rattaché à son compte hors de ses sites).
     */
    private function verifierAcces(Campagne $campagne): void
    {
        if ($this->scope->autorise($campagne->getSite())) {
            return;
        }
        $user = $this->getUser();
        if ($user instanceof User) {
            foreach ($campagne->getLots() as $lot) {
                if ($user->gereLot($lot)) {
                    return;
                }
            }
        }
        $this->scope->verifier($campagne->getSite());
    }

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

    /**
     * Soudures cochées regroupées par numéro de boîte, avec l'entité Boîte
     * correspondante quand elle existe.
     *
     * @return array<string, array{boite: ?Boite, soudures: list<CampagneSoudure>}>
     */
    private function boitesCochees(Campagne $campagne, Request $request, BoiteRepository $boiteRepository): array
    {
        $ids = array_map('intval', $request->request->all('soudures'));
        $parBoite = [];
        foreach ($campagne->getSoudures() as $soudure) {
            if (!\in_array($soudure->getId(), $ids, true)) {
                continue;
            }
            $numero = trim((string) $soudure->getRadiogramme()->getBoite());
            if ($numero === '') {
                continue;
            }
            $parBoite[$numero]['soudures'][] = $soudure;
            $parBoite[$numero]['boite'] ??= $boiteRepository->findOneBy(['site' => $campagne->getSite(), 'numero' => $numero]);
        }

        return $parBoite;
    }

    /**
     * @param list<CampagneSoudure> $soudures
     *
     * @return array<int, Lot> lots des soudures, indexés par id de lot
     */
    private function lotsDesSoudures(array $soudures): array
    {
        $lots = [];
        foreach ($soudures as $soudure) {
            if ($soudure->getLot() !== null) {
                $lots[$soudure->getLot()->getId()] = $soudure->getLot();
            }
        }

        return $lots;
    }

    /**
     * Le lot unique des soudures cochées, ou null quand il n'y en a pas
     * (sans lot) ou qu'elles en couvrent plusieurs (boîte commune).
     *
     * @param list<CampagneSoudure> $soudures
     */
    private function lotDesSoudures(array $soudures): ?Lot
    {
        $lots = $this->lotsDesSoudures($soudures);

        return \count($lots) === 1 ? reset($lots) : null;
    }

    private function checkCsrf(Request $request, string $id): void
    {
        if (!$this->csrf->isTokenValid(new CsrfToken($id, (string) $request->request->get('_csrf_token')))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
