<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Boite;
use App\Entity\CampagneSoudure;
use App\Entity\Emprunt;
use App\Entity\Radiogramme;
use App\Entity\User;
use App\Repository\BoiteRepository;
use App\Repository\LotRepository;
use App\Repository\RadiogrammeRepository;
use App\Services\SiteScope;
use App\Services\SortieMailer;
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
        private readonly SiteScope $scope,
        private readonly SortieMailer $sortieMailer,
    ) {
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, BoiteRepository $repository): Response
    {
        $criteria = array_filter(
            $request->query->all(),
            static fn ($v): bool => is_string($v) && $v !== ''
        );
        $sites = $this->scope->sites();

        return $this->render('boite/index.html.twig', [
            'result' => $repository->search(array_diff_key($criteria, ['page' => true]), max(1, (int) $request->query->get('page', 1)), $sites),
            'criteria' => $criteria,
            'sites' => $repository->findDistinctSites($sites),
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

        $boites = array_values(array_filter(
            $repository->findBy(
                array_intersect_key($criteria, array_flip(['site', 'traversee', 'armoire', 'etagere'])),
                ['numero' => 'ASC'],
                120
            ),
            fn (Boite $boite): bool => $this->scope->autorise($boite->getSite())
        ));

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
        $this->verifierAcces($boite);

        $soudures = $radiogrammeRepository->findBy(
            ['site' => $boite->getSite(), 'boite' => $boite->getNumero()],
            ['tranche' => 'ASC', 'systeme' => 'ASC', 'repere' => 'ASC'],
            100
        );

        return $this->render('boite/show.html.twig', [
            'boite' => $boite,
            'soudures' => $soudures,
            'lots' => $lotRepository->findForSite($boite->getSite()),
            'observations' => $this->entityManager->getRepository(\App\Entity\Observation::class)
                ->findBy(['boite' => $boite], ['createdAt' => 'DESC']),
        ]);
    }

    /**
     * Crée une soudure dans la boîte : localisation pré-remplie depuis la
     * boîte. Réservé aux admins de site.
     */
    #[Route('/{id}/soudures/nouvelle', name: 'soudure_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function soudureNew(Boite $boite, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($boite->getSite());

        $radiogramme = (new Radiogramme())
            ->setSite($boite->getSite())
            ->setTraversee($boite->getTraversee())
            ->setArmoire($boite->getArmoire())
            ->setEtagere($boite->getEtagere())
            ->setBoite($boite->getNumero());

        if ($request->isMethod('POST')) {
            $this->checkCsrf($request, 'soudure_form');
            $erreur = $this->hydrateSoudure($radiogramme, $request);
            if ($erreur !== null) {
                $this->addFlash('error', $erreur);
            } else {
                $this->entityManager->persist($radiogramme);
                $this->audit->log(
                    'soudure_creee',
                    "Soudure {$radiogramme->getSysteme()} {$radiogramme->getRepere()} créée dans la boîte {$boite->getNumero()}",
                    $boite,
                    ['repere' => $radiogramme->getRepere()]
                );
                $this->entityManager->flush();
                $this->addFlash('success', "Soudure « {$radiogramme->getRepere()} » ajoutée à la boîte {$boite->getNumero()}.");

                return $this->redirectToRoute('app_boite_show', ['id' => $boite->getId()]);
            }
        }

        return $this->render('boite/soudure_form.html.twig', [
            'boite' => $boite,
            'radiogramme' => $radiogramme,
            'mode' => 'nouvelle',
        ]);
    }

    /**
     * Corrige les données d'une soudure de la boîte (archives erronées).
     */
    #[Route('/{id}/soudures/{soudureId}/modifier', name: 'soudure_edit', requirements: ['id' => '\d+', 'soudureId' => '\d+'], methods: ['GET', 'POST'])]
    public function soudureEdit(Boite $boite, int $soudureId, Request $request, RadiogrammeRepository $radiogrammeRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->scope->verifier($boite->getSite());

        $radiogramme = $this->soudureDe($boite, $soudureId, $radiogrammeRepository);

        if ($request->isMethod('POST')) {
            $this->checkCsrf($request, 'soudure_form');
            $erreur = $this->hydrateSoudure($radiogramme, $request);
            if ($erreur !== null) {
                $this->addFlash('error', $erreur);
            } else {
                $this->audit->log(
                    'soudure_modifiee',
                    "Soudure {$radiogramme->getSysteme()} {$radiogramme->getRepere()} modifiée (boîte {$boite->getNumero()})",
                    $boite,
                    ['repere' => $radiogramme->getRepere()]
                );
                $this->entityManager->flush();
                $this->addFlash('success', "Soudure « {$radiogramme->getRepere()} » mise à jour.");

                return $this->redirectToRoute('app_boite_show', ['id' => $boite->getId()]);
            }
        }

        return $this->render('boite/soudure_form.html.twig', [
            'boite' => $boite,
            'radiogramme' => $radiogramme,
            'mode' => 'modifier',
        ]);
    }

    /**
     * Supprime une soudure inexistante. Refusée si la soudure est rattachée
     * à une campagne : il faut d'abord la retirer de la campagne.
     */
    #[Route('/{id}/soudures/{soudureId}/supprimer', name: 'soudure_delete', requirements: ['id' => '\d+', 'soudureId' => '\d+'], methods: ['POST'])]
    public function soudureDelete(Boite $boite, int $soudureId, Request $request, RadiogrammeRepository $radiogrammeRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->checkCsrf($request, 'soudure_delete');
        $this->scope->verifier($boite->getSite());

        $radiogramme = $this->soudureDe($boite, $soudureId, $radiogrammeRepository);

        $soudureCampagne = $this->entityManager->getRepository(CampagneSoudure::class)
            ->findOneBy(['radiogramme' => $radiogramme]);
        if ($soudureCampagne !== null) {
            $this->addFlash('error', "Cette soudure est rattachée à la campagne « {$soudureCampagne->getCampagne()->getNom()} » : retirez-la d'abord de la campagne.");
        } else {
            $repere = $radiogramme->getRepere();
            $this->entityManager->remove($radiogramme);
            $this->audit->log('soudure_supprimee', "Soudure {$repere} supprimée de la boîte {$boite->getNumero()}", $boite);
            $this->entityManager->flush();
            $this->addFlash('success', "Soudure « {$repere} » supprimée.");
        }

        return $this->redirectToRoute('app_boite_show', ['id' => $boite->getId()]);
    }

    /**
     * QR code pointant vers la fiche boîte (scan → sortie/retour).
     */
    #[Route('/{id}/qr.png', name: 'qr', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function qr(Boite $boite, BuilderInterface $qrBuilder): Response
    {
        $this->scope->verifier($boite->getSite());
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
        // Sortir une boîte est réservé aux admins de site.
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $this->checkCsrf($request, 'boite_sortir');
        $this->scope->verifier($boite->getSite());

        if ($boite->getStatut() === Boite::STATUT_SORTIE) {
            $this->addFlash('warning', "La boîte {$boite->getNumero()} est déjà sortie.");
            return $this->redirectToRoute('app_boite_show', ['id' => $boite->getId()]);
        }

        $lotId = (int) $request->request->getString('lot_id');
        $lot = null;
        foreach ($lotRepository->findForSite($boite->getSite()) as $candidat) {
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

        if ($lot !== null) {
            $this->sortieMailer->envoyer($lot, [$emprunt], $retour);
        }

        $this->addFlash('success', "Boîte {$boite->getNumero()} sortie pour {$emprunteur}.");

        return $this->redirectToRoute('app_boite_show', ['id' => $boite->getId()]);
    }

    #[Route('/{id}/retourner', name: 'retourner', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function retourner(Boite $boite, Request $request): Response
    {
        $this->checkCsrf($request, 'boite_retourner');
        $this->verifierAcces($boite);

        $emprunt = $boite->getEmpruntEnCours();
        // Retour : admin de site, ou responsable du lot qui détient la boîte.
        $user = $this->getUser();
        $autorise = $this->isGranted('ROLE_ADMIN')
            || ($emprunt?->getLot() !== null && $user instanceof User && $user->gereLot($emprunt->getLot()));
        if (!$autorise) {
            throw $this->createAccessDeniedException('Seuls les admins de site et le responsable du lot peuvent marquer la boîte retournée.');
        }

        if ($emprunt === null) {
            $this->addFlash('warning', "Aucun emprunt en cours pour la boîte {$boite->getNumero()}.");
        } else {
            $saisie = trim($request->request->getString('date'));
            $emprunt->setDateRetourEffective($saisie !== '' ? new \DateTimeImmutable($saisie) : new \DateTimeImmutable());
            $boite->setStatut(Boite::STATUT_DISPONIBLE);
            $this->audit->log('emprunt_retour', "Boîte {$boite->getNumero()} retournée par {$emprunt->getEmprunteur()}", $boite);
            $this->entityManager->flush();
            $this->addFlash('success', "Boîte {$boite->getNumero()} marquée comme retournée.");
        }

        return $this->redirectToRoute('app_boite_show', ['id' => $boite->getId()]);
    }

    /**
     * La soudure doit appartenir à la boîte de l'URL.
     */
    private function soudureDe(Boite $boite, int $soudureId, RadiogrammeRepository $radiogrammeRepository): Radiogramme
    {
        $radiogramme = $radiogrammeRepository->find($soudureId);
        if ($radiogramme === null || $radiogramme->getSite() !== $boite->getSite() || trim((string) $radiogramme->getBoite()) !== $boite->getNumero()) {
            throw $this->createNotFoundException('Soudure absente de cette boîte.');
        }

        return $radiogramme;
    }

    /**
     * Remplit la soudure depuis le formulaire. Renvoie un message d'erreur
     * ou null si les données sont valides.
     */
    private function hydrateSoudure(Radiogramme $r, Request $request): ?string
    {
        $texte = static function (string $cle, int $max) use ($request): ?string {
            $v = trim($request->request->getString($cle));

            return $v === '' ? null : mb_substr($v, 0, $max);
        };

        $tranche = trim($request->request->getString('tranche'));
        $systeme = $texte('systeme', 12);
        $repere = $texte('repere', 64);
        $traversee = $texte('traversee', 20);
        $boite = $texte('boite', 20);
        $titulaire = $texte('titulaire', 255);

        if (!ctype_digit($tranche) || $systeme === null || $repere === null || $traversee === null || $boite === null || $titulaire === null) {
            return 'Tranche, système, repère, travée, boîte et titulaire sont obligatoires.';
        }

        $date = null;
        $saisieDate = trim($request->request->getString('date'));
        if ($saisieDate !== '') {
            $date = \DateTime::createFromFormat('!Y-m', $saisieDate) ?: null;
            if ($date === null) {
                return 'La date doit être au format AAAA-MM.';
            }
        }

        $r->setTranche((int) $tranche)
            ->setSysteme($systeme)
            ->setLigne($texte('ligne', 255))
            ->setBigramme($texte('bigramme', 2))
            ->setPp($texte('pp', 3))
            ->setIso($texte('iso', 32))
            ->setRepere($repere)
            ->setVisite($texte('visite', 16))
            ->setTraversee($traversee)
            ->setArmoire($texte('armoire', 5))
            ->setEtagere($texte('etagere', 5))
            ->setBoite($boite)
            ->setOi($texte('oi', 20))
            ->setDate($date)
            ->setRf($texte('rf', 255))
            ->setCpp($texte('cpp', 255))
            ->setCsp($texte('csp', 255))
            ->setCommande($texte('commande', 255))
            ->setTitulaire($titulaire)
            ->setObservation($texte('observation', 2000))
            ->setIsIps($request->request->getBoolean('is_ips'))
            ->setIsQs($request->request->getBoolean('is_qs'));

        return null;
    }

    private function checkCsrf(Request $request, string $id): void
    {
        if (!$this->csrf->isTokenValid(new CsrfToken($id, (string) $request->request->get('_csrf_token')))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }

    /**
     * Lecture de la fiche : périmètre de sites, ou responsable du lot qui
     * détient la boîte (un lot peut être lié à son compte hors de ses sites).
     */
    private function verifierAcces(Boite $boite): void
    {
        if ($this->scope->autorise($boite->getSite())) {
            return;
        }
        $emprunt = $boite->getEmpruntEnCours();
        $user = $this->getUser();
        if (!($emprunt?->getLot() !== null && $user instanceof User && $user->gereLot($emprunt->getLot()))) {
            $this->scope->verifier($boite->getSite());
        }
    }
}
