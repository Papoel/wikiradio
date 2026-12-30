<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\CampagneInput;
use App\Entity\Campagne;
use App\Entity\Emprunt;
use App\Entity\Lot;
use App\Entity\User;
use App\Repository\CampagneRepository;
use App\Repository\LotRepository;
use App\Repository\RadiogrammeRepository;
use App\Repository\BoiteRepository;
use App\Services\AuditLogger;
use App\Services\BasketService;
use App\Services\CampagneSoudures;
use App\Services\SiteScope;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) couche de composition : orchestre les services du domaine
 */
#[Route('/campagnes', name: 'app_campagne_')]
class CampagneController extends AbstractController
{
    use ChecksCsrf;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BasketService $basket,
        private readonly CsrfTokenManagerInterface $csrf,
        private readonly AuditLogger $audit,
        private readonly SiteScope $scope,
        private readonly CampagneSoudures $soudures,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(CampagneRepository $repository, LotRepository $lots): Response
    {
        $campagnes = $repository->findRecent($this->scope->sites());
        // Un responsable voit aussi les campagnes qui contiennent un de ses
        // lots, même hors des sites de son périmètre.
        $user = $this->getUser();
        if ($user instanceof User && $user->isResponsable()) {
            $connues = array_fill_keys(array_map(
                static fn (Campagne $campagne): ?int => $campagne->getId(),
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
            $input = CampagneInput::fromRequest($request);
            $input->appliquer($campagne);
            $user = $this->getUser();
            $campagne->setCreatedBy($user instanceof User ? $user : null);

            if (!$this->scope->autorise($input->site)) {
                $this->addFlash('error', "Vous n'avez pas accès au site « {$input->site} ».");
            }
            if (!$input->isComplet()) {
                $this->addFlash('error', 'Le nom et le site sont obligatoires.');
            }
            if ($this->scope->autorise($input->site) && $input->isComplet()) {
                $this->soudures->integrer($campagne, null, $this->basket->items());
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
    public function show(Campagne $campagne, BoiteRepository $boiteRepository): Response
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
            $input = CampagneInput::fromRequest($request);
            $input->appliquer($campagne);
            $this->scope->verifier($campagne->getSite());

            $lotsHorsPeriode = $campagne->getLots()->filter(
                static fn (Lot $lot): bool => $campagne->getDateFin() !== null && $lot->getDateRetourPrevue() > $campagne->getDateFin()
            );

            if (!$input->isComplet()) {
                $this->addFlash('error', 'Le nom et le site sont obligatoires.');
            }
            if ($input->isComplet() && !$lotsHorsPeriode->isEmpty()) {
                $entreprises = $lotsHorsPeriode->map(static fn (Lot $lot): string => $lot->getEntreprise())->toArray();
                $this->addFlash('error', 'La date de fin précède la date limite de ces lots : ' . implode(', ', $entreprises) . '.');
            }
            if ($input->isComplet() && $lotsHorsPeriode->isEmpty()) {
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

    #[IsCsrfTokenValid('campagne_delete', tokenKey: '_csrf_token')]
    #[Route('/{id}/supprimer', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Campagne $campagne): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

        $emprunts = $this->entityManager->getRepository(Emprunt::class);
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

    #[IsCsrfTokenValid('campagne_statut', tokenKey: '_csrf_token')]
    #[Route('/{id}/statut', name: 'statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function changeStatut(Campagne $campagne, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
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
}
