<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Boite;
use App\Entity\Campagne;
use App\Entity\Emprunt;
use App\Entity\Lot;
use App\Entity\User;
use App\Repository\BoiteRepository;
use App\Repository\UserRepository;
use App\Services\AuditLogger;
use App\Services\RelanceService;
use App\Services\SiteScope;
use App\Services\SortieMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route(name: 'app_lot_')]
class LotController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BoiteRepository $boiteRepository,
        private readonly AuditLogger $audit,
        private readonly SortieMailer $sortieMailer,
        private readonly SiteScope $scope,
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
        $this->verifierAcces($lot);

        return $this->render('lot/show.html.twig', [
            'peut_gerer' => $this->peutGerer($lot),
            'lot' => $lot,
            'campagne' => $lot->getCampagne(),
            'boites' => $this->boiteRepository->findForLot($lot),
            'boitesSorties' => $this->boiteRepository->findSorties($lot->getCampagne()->getSite(), $lot->getSoudures()),
            'prochaineRelance' => $relances->prochaineRelance($lot, new \DateTimeImmutable('today')),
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
        if (!$this->peutGerer($lot)) {
            throw $this->createAccessDeniedException();
        }
        $this->verifierAcces($lot);

        $limite = $lot->getDateRetourPrevue();
        if ($lot->isEchu()) {
            $this->addFlash('error', sprintf(
                'La date limite de retour du lot (%s) est dépassée. Modifiez le lot avant de sortir des boîtes.',
                $limite->format('d/m/Y')
            ));

            return $this->back($lot);
        }

        $saisieDate = trim($request->request->getString('date'));
        $dateSortie = $saisieDate !== '' ? new \DateTimeImmutable($saisieDate) : new \DateTimeImmutable('today');
        $saisie = trim($request->request->getString('date_retour_prevue'));
        $retour = $saisie !== '' ? new \DateTimeImmutable($saisie) : $limite;
        $boites = $this->selectedBoites($lot, $request);

        if ($retour === null || $boites === []) {
            $this->addFlash('error', 'Une date de retour prévue et au moins une boîte sont requises.');

            return $this->back($lot);
        }

        if ($limite !== null && $retour > $limite) {
            $this->addFlash('error', sprintf(
                'Le retour prévu (%s) dépasse la date limite du lot (%s).',
                $retour->format('d/m/Y'),
                $limite->format('d/m/Y')
            ));

            return $this->back($lot);
        }

        $campagne = $lot->getCampagne();
        $emprunteur = $lot->getResponsableNom() ?? $lot->getEntreprise();
        $sorties = [];
        foreach ($boites as $boite) {
            if ($boite->getStatut() === Boite::STATUT_SORTIE) {
                continue;
            }

            $emprunt = (new Emprunt())
                ->setBoite($boite)
                ->setCampagne($campagne)
                ->setLot($lot)
                ->setEmprunteur($emprunteur)
                ->setEntreprise($lot->getEntreprise())
                ->setEmprunteurEmail($lot->getResponsableEmail())
                ->setDateSortie($dateSortie)
                ->setDateRetourPrevue($retour)
                ->setCommentaire(trim($request->request->getString('commentaire')) ?: null)
                ->setCreatedBy($this->getUser());

            $boite->setStatut(Boite::STATUT_SORTIE);
            $this->entityManager->persist($emprunt);
            $this->audit->log(
                'emprunt_sortie',
                "Boîte {$boite->getNumero()} sortie pour {$lot->getEntreprise()} (campagne « {$campagne->getNom()} »)",
                $boite,
                ['campagne' => $campagne->getNom(), 'lot' => $lot->getEntreprise(), 'retour_prevu' => $retour->format('Y-m-d')]
            );
            $sorties[] = $emprunt;
        }
        $this->entityManager->flush();

        if ($sorties !== []) {
            $this->sortieMailer->envoyer($lot, $sorties, $retour);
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
        if (!$this->peutGerer($lot)) {
            throw $this->createAccessDeniedException();
        }
        $this->verifierAcces($lot);

        $saisie = trim($request->request->getString('date'));
        $dateRetour = $saisie !== '' ? new \DateTimeImmutable($saisie) : new \DateTimeImmutable();

        $boites = $this->selectedBoites($lot, $request);
        if ($boites === []) {
            $this->addFlash('info', 'Cochez au moins une boîte.');

            return $this->back($lot);
        }

        $retournees = 0;
        $autresLots = 0;
        $dejaRendues = [];
        foreach ($boites as $boite) {
            $emprunt = $boite->getEmpruntEnCours();
            if ($emprunt === null) {
                $dejaRendues[] = $boite->getNumero();
                continue;
            }
            // La boîte est partagée et c'est une autre entreprise qui la détient.
            if ($emprunt->getLot() !== null && $emprunt->getLot() !== $lot) {
                ++$autresLots;
                continue;
            }
            $emprunt->setDateRetourEffective($dateRetour);
            $boite->setStatut(Boite::STATUT_DISPONIBLE);
            $this->audit->log(
                'emprunt_retour',
                "Boîte {$boite->getNumero()} retournée par {$emprunt->getEmprunteur()} (campagne « {$lot->getCampagne()->getNom()} »)",
                $boite,
                ['campagne' => $lot->getCampagne()->getNom(), 'lot' => $lot->getEntreprise()]
            );
            ++$retournees;
        }
        $this->entityManager->flush();

        $messages = array_filter([
            $retournees > 0 ? "{$retournees} boîte(s) marquée(s) comme retournée(s)." : null,
            $dejaRendues !== [] ? 'Déjà aux archives : ' . implode(', ', $dejaRendues) . '.' : null,
            $autresLots > 0 ? "{$autresLots} boîte(s) détenue(s) par une autre entreprise." : null,
        ]);
        $this->addFlash($retournees > 0 ? 'success' : 'info', implode(' ', $messages));

        return $this->back($lot);
    }

    /**
     * Retire une soudure du lot : elle repasse « à répartir » dans la
     * campagne. Réservé aux admins et au responsable du lot.
     */
    #[IsCsrfTokenValid('lot_retirer_soudure', tokenKey: '_csrf_token')]
    #[Route('/lots/{id}/soudures/{soudureId}/retirer', name: 'retirer_soudure', requirements: ['id' => '\d+', 'soudureId' => '\d+'], methods: ['POST'])]
    public function retirerSoudure(Lot $lot, int $soudureId): Response
    {
        if (!$this->peutGerer($lot)) {
            throw $this->createAccessDeniedException('Ce lot ne relève pas de votre responsabilité.');
        }
        $this->verifierAcces($lot);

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
        $this->verifierAcces($lot);

        return new Response($this->sortieMailer->genererPdf($lot), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('inline; filename="lot-%d-%s.pdf"', $lot->getId(), date('Ymd')),
        ]);
    }

    private function form(Lot $lot, Request $request): Response
    {
        $campagne = $lot->getCampagne();
        $ancienneDate = $lot->getDateRetourPrevue();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('lot_form', $request->request->getString('_csrf_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }

            $date = trim($request->request->getString('date_retour_prevue'));
            // Un compte choisi dans la liste fait foi pour le nom et
            // l'e-mail ; sinon on retombe sur la saisie manuelle puis
            // sur la résolution de l'e-mail vers un compte existant.
            $users = $this->entityManager->getRepository(User::class);
            $responsable = $this->compteChoisi($users, $request->request->getString('responsable_compte'));
            if ($responsable !== null) {
                $lot->setResponsable($responsable)
                    ->setResponsableNom($responsable->getDisplayName())
                    ->setResponsableEmail($responsable->getEmail());
            } else {
                $email = trim($request->request->getString('responsable_email')) ?: null;
                $responsable = $email !== null ? $users->findOneBy(['email' => mb_strtolower($email)]) : null;
                $lot->setResponsableNom(trim($request->request->getString('responsable_nom')) ?: null)
                    ->setResponsableEmail($email)
                    ->setResponsable($responsable);
            }
            $lot->setEntreprise(trim($request->request->getString('entreprise')))
                ->setDateRetourPrevue($date !== '' ? new \DateTimeImmutable($date) : null);
            // Le responsable hérite du site de la campagne dans son périmètre
            // de lecture : il consulte les radiogrammes du site de son lot.
            if ($responsable !== null && $responsable->isResponsable()) {
                $responsable->addSite($campagne->getSite());
            }

            $erreur = $this->validate($lot);
            if ($erreur === null) {
                $creation = $lot->getId() === null;
                $campagne->addLot($lot);
                $this->entityManager->persist($lot);
                $this->reporterDateSurEmprunts($lot, $ancienneDate);
                $this->entityManager->flush();
                $this->audit->log(
                    $creation ? 'lot_cree' : 'lot_modifie',
                    sprintf('Lot %s %s (campagne « %s »)', $lot->getEntreprise(), $creation ? 'créé' : 'modifié', $campagne->getNom()),
                    $lot
                );
                $this->entityManager->flush();
                $this->addFlash('success', "Lot {$lot->getEntreprise()} enregistré.");

                return $this->back($lot);
            }
            $this->addFlash('error', $erreur);
        }

        $lots = $this->entityManager->getRepository(Lot::class);
        $comptes = $this->entityManager->getRepository(User::class)->findResponsables();

        return $this->render('lot/form.html.twig', [
            'lot' => $lot,
            'campagne' => $campagne,
            'entreprises' => $lots->entreprises(),
            'responsablesJson' => json_encode([
                'parEntreprise' => $lots->responsablesParEntreprise(),
                'comptes' => array_map(static fn (User $u) => [
                    'id' => $u->getId(), 'nom' => $u->getDisplayName(), 'email' => $u->getEmail(),
                ], $comptes),
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP),
        ]);
    }

    /**
     * Compte responsable choisi dans la liste déroulante du formulaire.
     * Un identifiant qui ne désigne pas un compte ROLE_RESPONSABLE est
     * ignoré : la saisie manuelle reprend la main.
     */
    private function compteChoisi(UserRepository $users, string $id): ?User
    {
        $compte = $id !== '' ? $users->find((int) $id) : null;

        return $compte !== null && $compte->isResponsable() ? $compte : null;
    }

    private function validate(Lot $lot): ?string
    {
        $date = $lot->getDateRetourPrevue();
        $debut = $lot->getCampagne()->getDateDebut();
        $fin = $lot->getCampagne()->getDateFin();

        return match (true) {
            $lot->getEntreprise() === '' => 'Le nom de l\'entreprise est obligatoire.',
            $date === null => 'La date limite de retour est obligatoire.',
            $lot->getResponsableEmail() !== null && filter_var($lot->getResponsableEmail(), FILTER_VALIDATE_EMAIL) === false => 'L\'email du responsable est invalide.',
            $debut !== null && $date < $debut => sprintf('La date limite précède le début de la campagne (%s).', $debut->format('d/m/Y')),
            $fin !== null && $date > $fin => sprintf('La date limite dépasse la fin de la campagne (%s).', $fin->format('d/m/Y')),
            default => null,
        };
    }

    /**
     * Les emprunts en cours suivent la nouvelle date limite, sauf ceux à qui
     * une date plus proche a été donnée à la sortie.
     */
    private function reporterDateSurEmprunts(Lot $lot, ?\DateTimeImmutable $ancienneDate): void
    {
        $nouvelle = $lot->getDateRetourPrevue();
        foreach ($lot->getEmpruntsEnCours() as $emprunt) {
            if ($emprunt->getDateRetourPrevue() == $ancienneDate || $emprunt->getDateRetourPrevue() > $nouvelle) {
                $emprunt->setDateRetourPrevue($nouvelle);
            }
            $emprunt->setEntreprise($lot->getEntreprise())
                ->setEmprunteur($lot->getResponsableNom() ?? $lot->getEntreprise())
                ->setEmprunteurEmail($lot->getResponsableEmail());
        }
    }

    /**
     * @return Boite[] boîtes cochées qui appartiennent au lot
     */
    private function selectedBoites(Lot $lot, Request $request): array
    {
        $ids = array_map('intval', $request->request->all('boites'));

        return array_values(array_filter(
            $this->boiteRepository->findForLot($lot),
            static fn (Boite $boite): bool => \in_array($boite->getId(), $ids, true)
        ));
    }

    /**
     * Gestion des soudures du lot : admins, ou responsable dont l'e-mail
     * est celui du lot.
     */
    private function peutGerer(Lot $lot): bool
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return true;
        }
        $user = $this->getUser();

        return $user instanceof User && $user->gereLot($lot);
    }

    /**
     * Accès au lot : périmètre de sites, ou responsable du lot même hors
     * de ses sites (le compte du responsable est lié au lot).
     */
    private function verifierAcces(Lot $lot): void
    {
        $user = $this->getUser();
        if (
            !$this->scope->autorise($lot->getCampagne()->getSite())
            && !($user instanceof User && $user->gereLot($lot))
        ) {
            $this->scope->verifier($lot->getCampagne()->getSite());
        }
    }

    private function back(Lot $lot): Response
    {
        return $this->redirectToRoute('app_lot_show', ['id' => $lot->getId()]);
    }
}
