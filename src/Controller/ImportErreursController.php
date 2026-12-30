<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\RadiogrammeError;
use App\Repository\RadiogrammeErrorRepository;
use App\Services\AuditLogger;
use App\Services\Import\RadiogrammeImporter;
use App\Services\Import\RadiogrammeNormalizer;
use App\Services\SiteScope;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/**
 * Correction des lignes rejetées à l'import : liste filtrée, correction
 * unitaire ou en masse, marquage « ignoré ».
 */
#[Route('/imports', name: 'app_import_')]
class ImportErreursController extends AbstractController
{
    /** Champs proposés au formulaire de correction d'une ligne rejetée. */
    private const CORRECTION_FIELDS = [
        'tranche' => 'Tranche *', 'repere' => 'Repère / Soudure *', 'boite' => 'Boîte *',
        'traversee' => 'Travée', 'armoire' => 'Armoire', 'etagere' => 'Étagère',
        'systeme' => 'Système', 'ligne' => 'Ligne', 'bigramme' => 'Bigramme',
        'iso' => 'Iso', 'visite' => 'Visite', 'pp' => 'PP',
        'oi' => 'OI', 'date' => 'Date', 'rf' => 'RF',
        'titulaire' => 'Titulaire / Société', 'csp' => 'CSP', 'cpp' => 'CPP', 'commande' => 'Commande',
        'observation' => 'Observations', 'isIps' => 'IPS', 'isQs' => 'QS',
    ];

    public function __construct(
        private readonly RadiogrammeImporter $importer,
        private readonly SiteScope $scope,
    ) {
    }

    #[Route('/erreurs', name: 'erreurs', methods: ['GET'])]
    public function erreurs(Request $request, RadiogrammeErrorRepository $repository): Response
    {
        $filtres = [
            'motif' => trim($request->query->getString('motif')),
            'fichier' => trim($request->query->getString('fichier')),
        ];

        $sites = $this->scope->sites();

        return $this->render('import/erreurs.html.twig', [
            'resultat' => $repository->searchUnresolved($filtres, max(1, $request->query->getInt('page')), $sites),
            'motifs' => $repository->motifsAvecCompteurs($sites),
            'filtres' => $filtres,
            'champs_masse' => array_map(static fn (string $label): string => rtrim($label, ' *'), array_diff_key(self::CORRECTION_FIELDS, ['isIps' => 1, 'isQs' => 1])),
        ]);
    }

    #[IsCsrfTokenValid('import', tokenKey: '_csrf_token')]
    #[Route('/erreurs/correction', name: 'erreurs_correction', methods: ['POST'])]
    public function erreursCorrection(Request $request, RadiogrammeErrorRepository $repository, RadiogrammeNormalizer $normalizer, AuditLogger $audit, EntityManagerInterface $entityManager): Response
    {
        /** @var array<string, string> $masse */
        $masse = $request->request->all('masse');
        $filtres = ['motif' => trim($masse['motif'] ?? ''), 'fichier' => trim($masse['fichier'] ?? '')];
        $retour = $this->redirectToRoute('app_import_erreurs', $filtres);

        $champ = $masse['champ'] ?? '';
        if (!isset(self::CORRECTION_FIELDS[$champ])) {
            $this->addFlash('error', 'Choisissez le champ à corriger.');

            return $retour;
        }
        $valeur = trim($masse['valeur'] ?? '');
        $erreurs = ($masse['portee'] ?? '') === 'filtre'
            ? $repository->unresolvedMatching($filtres, $this->scope->sites())
            : $this->cochees($request, $repository);
        if ($erreurs === []) {
            $this->addFlash('error', 'Aucune ligne concernée : cochez des lignes ou affinez le filtre.');

            return $retour;
        }

        [$valides, $enEchec] = $this->corrigerLignes($erreurs, $champ, $valeur, $normalizer);
        if ($valides !== []) {
            $this->importer->insererLignes(array_column($valides, 0));
            foreach ($valides as [, $erreur]) {
                $erreur->setIsResolved(true);
            }
        }
        $audit->log('import', sprintf('Correction en masse (%s = « %s ») : %d soudure(s) enregistrée(s), %d ligne(s) toujours en erreur', $champ, $valeur, \count($valides), $enEchec));
        $entityManager->flush();
        $this->addFlash($enEchec > 0 ? 'info' : 'success', sprintf('%d soudure(s) enregistrée(s), %d ligne(s) toujours en erreur.', \count($valides), $enEchec));

        return $retour;
    }

    #[Route('/erreurs/{id}', name: 'erreur_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function erreurShow(RadiogrammeError $erreur): Response
    {
        $this->scope->verifier($erreur->getSite());

        return $this->render('import/erreur.html.twig', [
            'erreur' => $erreur,
            'record' => $this->record($erreur),
            'champs' => self::CORRECTION_FIELDS,
            'echec' => null,
        ]);
    }

    #[IsCsrfTokenValid('import', tokenKey: '_csrf_token')]
    #[Route('/erreurs/{id}', name: 'erreur_corriger', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function erreurCorriger(RadiogrammeError $erreur, Request $request, RadiogrammeNormalizer $normalizer, AuditLogger $audit, EntityManagerInterface $entityManager): Response
    {
        $this->scope->verifier($erreur->getSite());

        /** @var array<string, string> $record */
        $record = $request->request->all('record');
        try {
            $row = $normalizer->toRow($record, $erreur->getSite());
        } catch (InvalidArgumentException $e) {
            $erreur->setDonnees($record)->setErrorMessage($e->getMessage());
            $entityManager->flush();

            return $this->render('import/erreur.html.twig', [
                'erreur' => $erreur,
                'record' => $record,
                'champs' => self::CORRECTION_FIELDS,
                'echec' => $e->getMessage(),
            ]);
        }

        $this->importer->insererLigne($row);
        $erreur->setIsResolved(true);
        $audit->log('import', sprintf('Erreur #%d corrigée : soudure « %s » enregistrée', $erreur->getId(), $row['repere'] ?? ''));
        $entityManager->flush();
        $this->addFlash('success', sprintf('La soudure « %s » a été enregistrée.', $row['repere'] ?? ''));

        return $this->redirectToRoute('app_import_erreurs');
    }

    #[IsCsrfTokenValid('import', tokenKey: '_csrf_token')]
    #[Route('/erreurs/{id}/ignorer', name: 'erreur_ignorer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function erreurIgnorer(RadiogrammeError $erreur, EntityManagerInterface $entityManager): Response
    {
        $this->scope->verifier($erreur->getSite());
        $erreur->setIsResolved(true);
        $entityManager->flush();
        $this->addFlash('success', 'Ligne marquée comme traitée : elle ne sera pas importée.');

        return $this->redirectToRoute('app_import_erreurs');
    }

    #[IsCsrfTokenValid('import', tokenKey: '_csrf_token')]
    #[Route('/erreurs/ignorer', name: 'erreurs_ignorer', methods: ['POST'])]
    public function erreursIgnorer(Request $request, RadiogrammeErrorRepository $repository, EntityManagerInterface $entityManager): Response
    {
        $erreurs = $this->cochees($request, $repository);
        foreach ($erreurs as $erreur) {
            $erreur->setIsResolved(true);
        }
        if ($erreurs !== []) {
            $entityManager->flush();
            $this->addFlash('success', \count($erreurs) . ' ligne(s) marquée(s) comme traitée(s).');
        }

        return $this->redirectToRoute('app_import_erreurs', $request->query->all());
    }

    /**
     * Valide chaque ligne avec la valeur corrigée.
     *
     * @param RadiogrammeError[] $erreurs
     *
     * @return array{0: list<array{0: array<string, mixed>, 1: RadiogrammeError}>, 1: int} lignes validées et nombre d'échecs
     */
    private function corrigerLignes(array $erreurs, string $champ, string $valeur, RadiogrammeNormalizer $normalizer): array
    {
        $valides = [];
        $enEchec = 0;
        foreach ($erreurs as $erreur) {
            $donnees = $erreur->getDonnees() ?: $this->record($erreur);
            $donnees[$champ] = $valeur;
            try {
                $valides[] = [$normalizer->toRow($donnees, $erreur->getSite()), $erreur];
            } catch (InvalidArgumentException $e) {
                $erreur->setDonnees($donnees)->setErrorType($e->getMessage())->setErrorMessage($e->getMessage());
                ++$enEchec;
            }
        }

        return [$valides, $enEchec];
    }

    /** Lignes cochées dans la page, restreintes au périmètre de l'utilisateur. */
    /** @return list<RadiogrammeError> */
    private function cochees(Request $request, RadiogrammeErrorRepository $repository): array
    {
        $ids = array_filter(array_map(
            static fn (mixed $valeur): int => is_scalar($valeur) ? (int) $valeur : 0,
            (array) $request->request->all('ids')
        ));

        return array_values(array_filter(
            $repository->findBy(['id' => $ids, 'isResolved' => false]),
            fn (RadiogrammeError $e): bool => $this->scope->autorise($e->getSite())
        ));
    }

    /**
     * Valeurs pré-remplies du formulaire de correction : la ligne brute quand elle
     * est connue (import web), sinon les champs déjà typés de l'erreur (import en
     * ligne de commande).
     *
     * @return array<string, string>
     */
    private function record(RadiogrammeError $erreur): array
    {
        if ($erreur->getDonnees()) {
            return $erreur->getDonnees();
        }

        $record = [];
        foreach (array_keys(self::CORRECTION_FIELDS) as $champ) {
            $record[$champ] = match ($champ) {
                'tranche' => (string) ($erreur->getTranche() ?: ''),
                'date' => $erreur->getDate()?->format('d/m/Y') ?? '',
                'isIps' => $erreur->isIps() ? '1' : '',
                'isQs' => $erreur->isQs() ? '1' : '',
                'ligne' => (string) ($erreur->getLigne() ?? ''),
                default => (string) ($erreur->{'get' . ucfirst($champ)}() ?? ''),
            };
        }

        return $record;
    }
}
