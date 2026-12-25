<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Boite;
use App\Entity\Campagne;
use App\Entity\Emprunt;
use App\Entity\Lot;
use App\Repository\BoiteRepository;
use App\Services\AuditLogger;
use App\Services\RelanceService;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route(name: 'app_lot_')]
class LotController extends AbstractController
{
    private const MAIL_FROM = 'wikiradio@wikiradio.fr';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BoiteRepository $boiteRepository,
        private readonly AuditLogger $audit,
        private readonly MailerInterface $mailer,
    ) {
    }

    #[Route('/campagnes/{id}/lots/nouveau', name: 'new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function new(Campagne $campagne, Request $request): Response
    {
        $lot = (new Lot())->setCampagne($campagne)->setDateRetourPrevue($campagne->getDateFin());

        return $this->form($lot, $request);
    }

    #[Route('/lots/{id}/modifier', name: 'edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Lot $lot, Request $request): Response
    {
        return $this->form($lot, $request);
    }

    #[Route('/lots/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Lot $lot, RelanceService $relances): Response
    {
        return $this->render('lot/show.html.twig', [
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
        $limite = $lot->getDateRetourPrevue();
        if ($lot->isEchu()) {
            $this->addFlash('error', sprintf(
                'La date limite de retour du lot (%s) est dépassée. Modifiez le lot avant de sortir des boîtes.',
                $limite->format('d/m/Y')
            ));

            return $this->back($lot);
        }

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
            $sorties[] = $boite;
        }
        $this->entityManager->flush();

        if ($sorties !== [] && $lot->getResponsableEmail() !== null) {
            $this->mail($lot, sprintf('Sortie de %d boîte(s)', \count($sorties)), 'emails/sortie_boites.html.twig', [
                'boites' => $sorties,
                'retourPrevue' => $retour,
            ]);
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
            $emprunt->setDateRetourEffective(new \DateTimeImmutable());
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

    #[Route('/lots/{id}/pdf', name: 'pdf', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function pdf(Lot $lot): Response
    {
        $dompdf = new Dompdf();
        $dompdf->getOptions()->setIsPhpEnabled(true);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->loadHtml($this->renderView('lot/pdf.html.twig', [
            'lot' => $lot,
            'campagne' => $lot->getCampagne(),
            'boites' => $this->boiteRepository->findForSoudures($lot->getCampagne()->getSite(), $lot->getSoudures()),
        ]), 'UTF-8');
        $dompdf->render();

        return new Response($dompdf->output(), Response::HTTP_OK, [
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
            $lot->setEntreprise(trim($request->request->getString('entreprise')))
                ->setResponsableNom(trim($request->request->getString('responsable_nom')) ?: null)
                ->setResponsableEmail(trim($request->request->getString('responsable_email')) ?: null)
                ->setDateRetourPrevue($date !== '' ? new \DateTimeImmutable($date) : null);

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

        return $this->render('lot/form.html.twig', ['lot' => $lot, 'campagne' => $campagne]);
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
     * @param array<string, mixed> $context
     */
    private function mail(Lot $lot, string $sujet, string $template, array $context): void
    {
        $this->mailer->send((new Email())
            ->from(self::MAIL_FROM)
            ->to($lot->getResponsableEmail())
            ->subject(sprintf('[WikiRadio] %s : %s, campagne « %s »', $sujet, $lot->getEntreprise(), $lot->getCampagne()->getNom()))
            ->html($this->renderView($template, $context + ['lot' => $lot, 'campagne' => $lot->getCampagne()])));
    }

    private function back(Lot $lot): Response
    {
        return $this->redirectToRoute('app_lot_show', ['id' => $lot->getId()]);
    }
}
