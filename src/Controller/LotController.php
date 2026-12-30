<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\LotInput;
use App\Dto\SortieData;
use App\Entity\Boite;
use App\Entity\Campagne;
use App\Entity\Lot;
use App\Entity\User;
use App\Repository\BoiteRepository;
use App\Repository\LotRepository;
use App\Repository\UserRepository;
use App\Security\Voter\LotVoter;
use App\Services\AuditLogger;
use App\Services\EmpruntService;
use App\Services\LotManager;
use App\Services\RelanceService;
use App\Services\SiteScope;
use App\Services\SortieMailer;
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
#[Route(name: 'app_lot_')]
class LotController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BoiteRepository $boiteRepository,
        private readonly AuditLogger $audit,
        private readonly SortieMailer $sortieMailer,
        private readonly SiteScope $scope,
        private readonly EmpruntService $emprunts,
        private readonly LotManager $lots,
        private readonly LotRepository $lotRepository,
        private readonly UserRepository $userRepository,
    ) {
    }

    #[Route('/campagnes/{id}/lots/nouveau', name: 'new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function new(Campagne $campagne, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($campagne->getSite());

        $lot = (new Lot())->setCampagne($campagne)->setDateRetourPrevue($campagne->getDateFin());

        return $this->form($lot, $request);
    }

    #[Route('/lots/{id}/modifier', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Lot $lot, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($lot->getCampagne()->getSite());

        return $this->form($lot, $request);
    }

    #[Route('/lots/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Lot $lot, RelanceService $relances): Response
    {
        $this->denyAccessUnlessGranted(LotVoter::VOIR, $lot);

        return $this->render('lot/show.html.twig', [
            'peut_gerer' => $this->isGranted(LotVoter::GERER, $lot),
            'lot' => $lot,
            'campagne' => $lot->getCampagne(),
            'boites' => $this->boiteRepository->findForLot($lot),
            'boitesSorties' => $this->boiteRepository->findSorties($lot->getCampagne()->getSite(), $lot->getSoudures()),
            'prochaineRelance' => $relances->prochaineRelance($lot, new DateTimeImmutable('today')),
        ]);
    }

    #[IsCsrfTokenValid('lot_delete', tokenKey: '_csrf_token')]
    #[Route('/lots/{id}/supprimer', name: 'delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Lot $lot): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($lot->getCampagne()->getSite());

        if ($lot->getEmpruntsEnCours() !== []) {
            $this->addFlash('error', 'Ce lot a des boîtes sorties : enregistrez leur retour avant de le supprimer.');

            return $this->back($lot);
        }

        $campagne = $lot->getCampagne();
        $this->audit->log('lot_supprime', "Lot {$lot->getEntreprise()} supprimé de « {$campagne->getNom()} »", $lot);
        foreach ($lot->getSoudures() as $soudure) {
            $soudure->setLot(null);
        }
        $this->entityManager->remove($lot);
        $this->entityManager->flush();
        $this->addFlash('success', "Lot {$lot->getEntreprise()} supprimé. Ses soudures sont à répartir.");

        return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
    }

    #[IsCsrfTokenValid('lot_boites', tokenKey: '_csrf_token')]
    #[Route('/lots/{id}/sortir-boites', name: 'sortir_boites', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function sortirBoites(Lot $lot, Request $request): Response
    {
        // Le responsable du lot peut déclarer la sortie de ses boîtes
        // (retrait direct aux archives sur certains sites).
        $this->denyAccessUnlessGranted(LotVoter::GERER, $lot);
        $this->denyAccessUnlessGranted(LotVoter::VOIR, $lot);

        $limite = $lot->getDateRetourPrevue();
        if ($lot->isEchu()) {
            assert($limite !== null);
            $this->addFlash('error', sprintf(
                'La date limite de retour du lot (%s) est dépassée. Modifiez le lot avant de sortir des boîtes.',
                $limite->format('d/m/Y')
            ));

            return $this->back($lot);
        }

        $sortie = $this->sortieDepuis($lot, $request);
        $boites = $this->selectedBoites($lot, $request);
        if ($sortie === null) {
            return $this->back($lot);
        }
        if ($boites === []) {
            $this->addFlash('error', 'Une date de retour prévue et au moins une boîte sont requises.');

            return $this->back($lot);
        }

        $sorties = [];
        foreach ($boites as $boite) {
            $emprunt = $this->emprunts->sortir($boite, $sortie, $this->getUser());
            if ($emprunt !== null) {
                $sorties[] = $emprunt;
            }
        }
        $this->entityManager->flush();

        if ($sorties !== []) {
            $this->sortieMailer->envoyer($lot, $sorties, $sortie->dateRetourPrevue);
        }

        $ignorees = \count($boites) - \count($sorties);
        $this->addFlash('success', sprintf('%d boîte(s) sortie(s) pour %s.', \count($sorties), $lot->getEntreprise())
            . ($ignorees > 0 ? " {$ignorees} déjà sortie(s) ignorée(s)." : ''));

        return $this->back($lot);
    }

    #[IsCsrfTokenValid('lot_boites', tokenKey: '_csrf_token')]
    #[Route('/lots/{id}/retourner-boites', name: 'retourner_boites', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function retournerBoites(Lot $lot, Request $request): Response
    {
        // Le responsable du lot gère les sorties et retours de ses boîtes.
        $this->denyAccessUnlessGranted(LotVoter::GERER, $lot);
        $this->denyAccessUnlessGranted(LotVoter::VOIR, $lot);

        $saisie = trim($request->request->getString('date'));
        $dateRetour = $saisie !== '' ? new DateTimeImmutable($saisie) : new DateTimeImmutable();

        $boites = $this->selectedBoites($lot, $request);
        if ($boites === []) {
            $this->addFlash('info', 'Cochez au moins une boîte.');

            return $this->back($lot);
        }

        $resultat = $this->emprunts->retournerSelection($boites, $lot, $dateRetour);
        $this->entityManager->flush();

        $messages = array_filter([
            $resultat['retournees'] > 0 ? "{$resultat['retournees']} boîte(s) marquée(s) comme retournée(s)." : null,
            $resultat['dejaRendues'] !== [] ? 'Déjà aux archives : ' . implode(', ', $resultat['dejaRendues']) . '.' : null,
            $resultat['autresLots'] > 0 ? "{$resultat['autresLots']} boîte(s) détenue(s) par une autre entreprise." : null,
        ]);
        $this->addFlash($resultat['retournees'] > 0 ? 'success' : 'info', implode(' ', $messages));

        return $this->back($lot);
    }

    /**
     * Paramètres de la sortie collective : dates saisies, bornées par la
     * limite du lot. Null quand la demande est invalide (flash déjà posé).
     */
    private function sortieDepuis(Lot $lot, Request $request): ?SortieData
    {
        $limite = $lot->getDateRetourPrevue();
        $saisieDate = trim($request->request->getString('date'));
        $dateSortie = $saisieDate !== '' ? new DateTimeImmutable($saisieDate) : new DateTimeImmutable('today');
        $saisie = trim($request->request->getString('date_retour_prevue'));
        $retour = $saisie !== '' ? new DateTimeImmutable($saisie) : $limite;

        if ($retour === null) {
            $this->addFlash('error', 'Une date de retour prévue et au moins une boîte sont requises.');

            return null;
        }
        if ($limite !== null && $retour > $limite) {
            $this->addFlash('error', sprintf(
                'Le retour prévu (%s) dépasse la date limite du lot (%s).',
                $retour->format('d/m/Y'),
                $limite->format('d/m/Y')
            ));

            return null;
        }

        $sortie = SortieData::pourLot($lot, trim($request->request->getString('commentaire')) ?: null, $dateSortie, $retour);
        if ($sortie === null) {
            $this->addFlash('error', 'Une date de retour prévue et au moins une boîte sont requises.');
        }

        return $sortie;
    }

    /**
     * Retire une soudure du lot : elle repasse « à répartir » dans la
     * campagne. Réservé aux admins et au responsable du lot.
     */
    #[IsCsrfTokenValid('lot_retirer_soudure', tokenKey: '_csrf_token')]
    #[Route('/lots/{id}/soudures/{soudureId}/retirer', name: 'retirer_soudure', requirements: ['id' => '\d+', 'soudureId' => '\d+'], methods: ['POST'])]
    public function retirerSoudure(Lot $lot, int $soudureId): Response
    {
        $this->denyAccessUnlessGranted(LotVoter::GERER, $lot, 'Ce lot ne relève pas de votre responsabilité.');
        $this->denyAccessUnlessGranted(LotVoter::VOIR, $lot);

        foreach ($lot->getSoudures() as $soudure) {
            if ($soudure->getId() === $soudureId) {
                $soudure->setLot(null);
                $this->audit->log(
                    'lot_soudure_retiree',
                    "Soudure retirée du lot {$lot->getEntreprise()} (« {$lot->getCampagne()->getNom()} »)",
                    $lot
                );
                $this->entityManager->flush();
                $this->addFlash('success', 'Soudure retirée du lot : elle repasse à répartir dans la campagne.');
                break;
            }
        }

        return $this->back($lot);
    }

    #[Route('/lots/{id}/pdf', name: 'pdf', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function pdf(Lot $lot): Response
    {
        $this->denyAccessUnlessGranted(LotVoter::VOIR, $lot);

        return new Response($this->sortieMailer->genererPdf($lot), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('inline; filename="lot-%d-%s.pdf"', $lot->getId(), date('Ymd')),
        ]);
    }

    private function form(Lot $lot, Request $request): Response
    {
        $campagne = $lot->getCampagne();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('lot_form', $request->request->getString('_csrf_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }

            $erreur = $this->lots->enregistrer($lot, LotInput::fromRequest($request));
            if ($erreur === null) {
                $this->addFlash('success', "Lot {$lot->getEntreprise()} enregistré.");

                return $this->back($lot);
            }
            $this->addFlash('error', $erreur);
        }

        $lots = $this->lotRepository;
        $comptes = $this->userRepository->findResponsables();

        return $this->render('lot/form.html.twig', [
            'lot' => $lot,
            'campagne' => $campagne,
            'entreprises' => $lots->entreprises(),
            'responsablesJson' => json_encode([
                'parEntreprise' => $lots->responsablesParEntreprise(),
                'comptes' => array_map(static fn (User $user) => [
                    'id' => $user->getId(), 'nom' => $user->getDisplayName(), 'email' => $user->getEmail(),
                ], $comptes),
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP),
        ]);
    }

    /**
     * @return Boite[] boîtes cochées qui appartiennent au lot
     */
    private function selectedBoites(Lot $lot, Request $request): array
    {
        $ids = array_map(static fn (mixed $valeur): int => is_scalar($valeur) ? (int) $valeur : 0, $request->request->all('boites'));

        return array_values(array_filter(
            $this->boiteRepository->findForLot($lot),
            static fn (Boite $boite): bool => \in_array($boite->getId(), $ids, true)
        ));
    }

    private function back(Lot $lot): Response
    {
        return $this->redirectToRoute('app_lot_show', ['id' => $lot->getId()]);
    }
}
