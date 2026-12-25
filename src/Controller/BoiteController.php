<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Boite;
use App\Entity\Emprunt;
use App\Repository\BoiteRepository;
use App\Repository\LotRepository;
use App\Repository\RadiogrammeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Endroid\QrCode\Builder\BuilderInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[Route('/boites', name: 'app_boite_')]
class BoiteController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CsrfTokenManagerInterface $csrf,
        private readonly \App\Services\AuditLogger $audit,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, BoiteRepository $repository): Response
    {
        $criteria = array_filter(
            $request->query->all(),
            static fn ($v): bool => is_string($v) && $v !== ''
        );

        return $this->render('boite/index.html.twig', [
            'result' => $repository->search(array_diff_key($criteria, ['page' => true]), max(1, (int) $request->query->get('page', 1))),
            'criteria' => $criteria,
            'sites' => $repository->findDistinctSites(),
        ]);
    }

    /**
     * Planche d'étiquettes QR (PDF) pour les boîtes correspondant aux filtres.
     */
    #[Route('/etiquettes', name: 'etiquettes', methods: ['GET'])]
    public function etiquettes(Request $request, BoiteRepository $repository, BuilderInterface $qrBuilder): Response
    {
        $criteria = array_filter(
            $request->query->all(),
            static fn ($v): bool => is_string($v) && $v !== ''
        );

        $boites = $repository->findBy(
            array_intersect_key($criteria, array_flip(['site', 'traversee', 'armoire', 'etagere'])),
            ['numero' => 'ASC'],
            120
        );

        $labels = [];
        foreach ($boites as $boite) {
            $url = $this->generateUrl('app_boite_show', ['id' => $boite->getId()], \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL);
            $qr = $qrBuilder->build(data: $url, size: 160, margin: 4);
            $labels[] = [
                'boite' => $boite,
                'qr' => 'data:' . $qr->getMimeType() . ';base64,' . base64_encode($qr->getString()),
            ];
        }

        $html = $this->renderView('boite/etiquettes.html.twig', ['labels' => $labels]);

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        return new Response($dompdf->output(), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="etiquettes-boites.pdf"',
        ]);
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Boite $boite, RadiogrammeRepository $radiogrammeRepository, LotRepository $lotRepository): Response
    {
        $soudures = $radiogrammeRepository->findBy(
            ['site' => $boite->getSite(), 'boite' => $boite->getNumero()],
            ['tranche' => 'ASC', 'systeme' => 'ASC', 'repere' => 'ASC'],
            100
        );

        return $this->render('boite/show.html.twig', [
            'boite' => $boite,
            'soudures' => $soudures,
            'lots' => $lotRepository->findForBoite($boite),
        ]);
    }

    /**
     * QR code pointant vers la fiche boîte (scan → sortie/retour).
     */
    #[Route('/{id}/qr.png', name: 'qr', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function qr(Boite $boite, BuilderInterface $qrBuilder): Response
    {
        $url = $this->generateUrl('app_boite_show', ['id' => $boite->getId()], \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL);
        $result = $qrBuilder->build(
            data: $url,
            size: 300,
            margin: 10,
        );

        return new Response($result->getString(), Response::HTTP_OK, ['Content-Type' => $result->getMimeType()]);
    }

    #[Route('/{id}/sortir', name: 'sortir', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function sortir(Boite $boite, Request $request, LotRepository $lotRepository): Response
    {
        $this->checkCsrf($request, 'boite_sortir');

        if ($boite->getStatut() === Boite::STATUT_SORTIE) {
            $this->addFlash('warning', "La boîte {$boite->getNumero()} est déjà sortie.");
            return $this->redirectToRoute('app_boite_show', ['id' => $boite->getId()]);
        }

        $lotId = (int) $request->request->getString('lot_id');
        $lot = null;
        foreach ($lotRepository->findForBoite($boite) as $candidat) {
            if ($candidat->getId() === $lotId) {
                $lot = $candidat;
            }
        }

        $emprunteur = trim($request->request->getString('emprunteur')) ?: ($lot?->getResponsableNom() ?? $lot?->getEntreprise());
        $saisie = trim($request->request->getString('date_retour_prevue'));
        $retour = $saisie !== '' ? new \DateTimeImmutable($saisie) : $lot?->getDateRetourPrevue();

        $erreur = match (true) {
            $emprunteur === null, $retour === null => 'Emprunteur et date de retour prévue sont obligatoires.',
            $lot?->isEchu() === true => 'La date limite de retour de ce lot est dépassée.',
            $lot?->getDateRetourPrevue() !== null && $retour > $lot->getDateRetourPrevue() => 'Le retour prévu dépasse la date limite du lot (' . $lot->getDateRetourPrevue()->format('d/m/Y') . ').',
            default => null,
        };
        if ($erreur !== null) {
            $this->addFlash('error', $erreur);
            return $this->redirectToRoute('app_boite_show', ['id' => $boite->getId()]);
        }

        $emprunt = (new Emprunt())
            ->setBoite($boite)
            ->setLot($lot)
            ->setCampagne($lot?->getCampagne())
            ->setEmprunteur($emprunteur)
            ->setEntreprise(trim($request->request->getString('entreprise')) ?: $lot?->getEntreprise())
            ->setEmprunteurEmail(trim($request->request->getString('emprunteur_email')) ?: $lot?->getResponsableEmail())
            ->setDateRetourPrevue($retour)
            ->setCommentaire(trim($request->request->getString('commentaire')) ?: null)
            ->setCreatedBy($this->getUser());

        $boite->setStatut(Boite::STATUT_SORTIE);

        $this->entityManager->persist($emprunt);
        $this->audit->log(
            'emprunt_sortie',
            "Boîte {$boite->getNumero()} sortie pour {$emprunteur}" . ($emprunt->getEntreprise() ? " ({$emprunt->getEntreprise()})" : ''),
            $boite,
            ['retour_prevu' => $retour->format('Y-m-d')]
        );
        $this->entityManager->flush();

        $this->addFlash('success', "Boîte {$boite->getNumero()} sortie pour {$emprunteur}.");

        return $this->redirectToRoute('app_boite_show', ['id' => $boite->getId()]);
    }

    #[Route('/{id}/retourner', name: 'retourner', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function retourner(Boite $boite, Request $request): Response
    {
        $this->checkCsrf($request, 'boite_retourner');

        $emprunt = $boite->getEmpruntEnCours();
        if ($emprunt === null) {
            $this->addFlash('warning', "Aucun emprunt en cours pour la boîte {$boite->getNumero()}.");
        } else {
            $emprunt->setDateRetourEffective(new \DateTimeImmutable());
            $boite->setStatut(Boite::STATUT_DISPONIBLE);
            $this->audit->log('emprunt_retour', "Boîte {$boite->getNumero()} retournée par {$emprunt->getEmprunteur()}", $boite);
            $this->entityManager->flush();
            $this->addFlash('success', "Boîte {$boite->getNumero()} marquée comme retournée.");
        }

        return $this->redirectToRoute('app_boite_show', ['id' => $boite->getId()]);
    }

    private function checkCsrf(Request $request, string $id): void
    {
        if (!$this->csrf->isTokenValid(new CsrfToken($id, (string) $request->request->get('_csrf_token')))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
