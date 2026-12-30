<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\SortieData;
use App\Entity\Boite;
use App\Entity\Campagne;
use App\Entity\CampagneSoudure;
use App\Entity\Emprunt;
use App\Entity\Lot;
use App\Repository\BoiteRepository;
use App\Services\EmpruntService;
use App\Services\SiteScope;
use App\Services\SortieMailer;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/**
 * Sorties et restitutions de boîtes par groupe de soudures cochées dans
 * une campagne.
 */
/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) couche de composition : orchestre les services du domaine
 */
#[Route('/campagnes', name: 'app_campagne_')]
class CampagneEmpruntsController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SiteScope $scope,
        private readonly SortieMailer $sortieMailer,
        private readonly EmpruntService $emprunts,
    ) {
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
        $dateSortie = $saisie !== '' ? new DateTimeImmutable($saisie) : new DateTimeImmutable('today');
        $commentaire = trim($request->request->getString('commentaire')) ?: null;

        $sorties = 0;
        $ignorees = [];
        $empruntsParLot = [];
        foreach ($this->boitesCochees($campagne, $request, $boiteRepository) as $numero => $groupe) {
            $emprunt = $this->sortirGroupe((string) $numero, $groupe, $commentaire, $dateSortie, $ignorees);
            if ($emprunt === null) {
                continue;
            }
            $lot = $emprunt->getLot();
            if ($lot !== null) {
                $empruntsParLot[$lot->getId()] ??= ['lot' => $lot, 'emprunts' => [], 'retour' => $emprunt->getDateRetourPrevue()];
                $empruntsParLot[$lot->getId()]['emprunts'][] = $emprunt;
            }
            ++$sorties;
        }

        if ($sorties > 0) {
            $this->entityManager->flush();
            $this->envoyerMails($empruntsParLot);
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
        $dateRestitution = $saisie !== '' ? new DateTimeImmutable($saisie) : new DateTimeImmutable('today');

        $retournees = 0;
        $ignorees = [];
        foreach ($this->boitesCochees($campagne, $request, $boiteRepository) as $numero => $groupe) {
            $motif = $this->restituerBoite($groupe, $dateRestitution);
            $motif !== null ? $ignorees[] = "{$numero} ({$motif})" : ++$retournees;
        }

        if ($retournees > 0) {
            $this->entityManager->flush();
        }
        $this->addFlash($retournees > 0 ? 'success' : 'info', "{$retournees} boîte(s) marquée(s) restituée(s)."
            . ($ignorees !== [] ? ' Ignorée(s) : ' . implode(', ', $ignorees) . '.' : ''));

        return $this->redirectToRoute('app_campagne_show', ['id' => $campagne->getId()]);
    }

    /**
     * Sortie d'une boîte pour un groupe de soudures cochées.
     * Renvoie null et empile le motif quand la boîte est ignorée.
     *
     * @param array{boite: ?Boite, soudures: list<CampagneSoudure>} $groupe
     * @param list<string> $ignorees
     */
    private function sortirGroupe(string $numero, array $groupe, ?string $commentaire, DateTimeImmutable $dateSortie, array &$ignorees): ?Emprunt
    {
        $boite = $groupe['boite'];
        $lot = $this->lotDesSoudures($groupe['soudures']);

        $motif = match (true) {
            $boite === null => 'boîte inconnue',
            $boite->getStatut() === Boite::STATUT_SORTIE => 'déjà sortie',
            $lot === null => 'sans lot, ou commune à plusieurs lots',
            $lot->isEchu() => "lot {$lot->getEntreprise()} échu",
            default => null,
        };
        if ($motif !== null) {
            $ignorees[] = "{$numero} ({$motif})";

            return null;
        }

        $sortie = SortieData::pourLot($lot, $commentaire, $dateSortie);
        if ($sortie === null) {
            $ignorees[] = "{$numero} (lot {$lot->getEntreprise()} sans date limite)";

            return null;
        }

        $emprunt = $this->emprunts->sortir($boite, $sortie, $this->getUser());
        if ($emprunt === null) {
            $ignorees[] = "{$numero} (déjà sortie)";
        }

        return $emprunt;
    }

    /**
     * Restitution d'une boîte. Renvoie le motif d'ignore, null si faite.
     *
     * @param array{boite: ?Boite, soudures: list<CampagneSoudure>} $groupe
     */
    private function restituerBoite(array $groupe, DateTimeImmutable $date): ?string
    {
        $boite = $groupe['boite'];
        if ($boite === null) {
            return 'boîte inconnue';
        }
        $emprunt = $boite->getEmpruntEnCours();
        if ($emprunt === null) {
            return 'aux archives';
        }
        $lots = $this->lotsDesSoudures($groupe['soudures']);
        if ($emprunt->getLot() !== null && !isset($lots[$emprunt->getLot()->getId()])) {
            return "détenue par {$emprunt->getLot()->getEntreprise()}";
        }

        $this->emprunts->retourner($boite, $date);

        return null;
    }

    /**
     * Un mail par lot : boîtes sorties et restantes, PDF en pièce jointe.
     *
     * @param array<int|string, array{lot: Lot, emprunts: list<Emprunt>, retour: DateTimeImmutable}> $empruntsParLot
     */
    private function envoyerMails(array $empruntsParLot): void
    {
        foreach ($empruntsParLot as $groupe) {
            $this->sortieMailer->envoyer($groupe['lot'], $groupe['emprunts'], $groupe['retour']);
        }
    }

    /**
     * Soudures cochées regroupées par numéro de boîte, avec l'entité Boîte
     * correspondante quand elle existe.
     *
     * @return array<string, array{boite: ?Boite, soudures: list<CampagneSoudure>}>
     */
    private function boitesCochees(Campagne $campagne, Request $request, BoiteRepository $boiteRepository): array
    {
        $ids = array_map(static fn (mixed $valeur): int => is_scalar($valeur) ? (int) $valeur : 0, $request->request->all('soudures'));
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
                $lots[(int) $soudure->getLot()->getId()] = $soudure->getLot();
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
}
