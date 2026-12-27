<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\RadiogrammeError;
use App\Repository\RadiogrammeErrorRepository;
use App\Repository\RadiogrammeRepository;
use App\Services\AuditLogger;
use App\Services\Import\RadiogrammeImporter;
use App\Services\Import\RadiogrammeNormalizer;
use App\Services\SiteScope;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/imports', name: 'app_import_')]
#[IsGranted('ROLE_ADMIN')]
class ImportController extends AbstractController
{
    private const TOKEN = ['token' => '[a-f0-9]{32}'];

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

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(RadiogrammeRepository $repository, RadiogrammeErrorRepository $erreurs): Response
    {
        $sites = $this->scope->sites();
        $options = $repository->getFilterOptions($sites);

        return $this->render('import/index.html.twig', [
            // Admin de site : ses sites attribués, pas ceux des radiogrammes
            // (un site sans données est justement celui qu'il va importer).
            'sites' => $sites ?? $options['sites'],
            'siteVerrouille' => $sites !== null && count($sites) === 1 ? $sites[0] : null,
            'tranches' => $options['tranches'],
            'datas' => $this->importer->datasFiles(),
            'datas_path' => $this->importer->datasPath(),
            'erreurs' => $erreurs->countUnresolved($sites),
        ]);
    }

    #[Route('/analyse', name: 'analyse', methods: ['POST'])]
    public function analyse(Request $request): Response
    {
        // Au-delà de post_max_size, PHP vide la requête : le jeton CSRF disparaît avec.
        if ($request->request->count() === 0 && (int) $request->server->get('CONTENT_LENGTH') > 0) {
            return $this->refuser('Envoi trop volumineux pour le serveur (limite : ' . ini_get('post_max_size') . ').');
        }
        if (!$this->isCsrfTokenValid('import', $request->request->getString('_csrf_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $site = mb_strtoupper(trim($request->request->getString('site')));
        if ($site === '' || mb_strlen($site) > 50) {
            return $this->refuser('Indiquez le site d\'origine des données.');
        }
        $this->scope->verifier($site);

        // Les classeurs Excel volumineux dépassent les limites d'une requête ordinaire.
        ini_set('memory_limit', '1G');
        set_time_limit(300);

        $depuisDatas = $request->request->getString('source') === 'datas';
        $files = $depuisDatas ? $this->importer->datasFiles() : [];
        /** @var UploadedFile $upload */
        foreach ($depuisDatas ? [] : $request->files->all('fichiers') as $upload) {
            $name = basename($upload->getClientOriginalName());
            if (!$upload->isValid()) {
                return $this->refuser("{$name} : {$upload->getErrorMessage()}");
            }
            if (!preg_match('/\.(csv|xlsx?)$/i', $name, $extension)) {
                return $this->refuser("{$name} : seuls les fichiers .xls, .xlsx et .csv sont acceptés.");
            }
            // Le lecteur choisit le format d'après l'extension : on la conserve.
            $path = $upload->getPathname() . strtolower($extension[0]);
            copy($upload->getPathname(), $path);
            $files[$path] = $name;
        }
        if ($files === []) {
            return $this->refuser('Sélectionnez au moins un fichier.');
        }

        $token = $this->importer->analyser($files, $site);
        if (!$depuisDatas) {
            array_map(unlink(...), array_keys($files));
        }
        if (($rejetees = $this->importer->rapport($token)['totaux']['rejetees'] ?? 0) > 0) {
            $this->addFlash('info', sprintf('%d ligne(s) rejetée(s) sont déjà dans « Erreurs à corriger ».', $rejetees));
        }

        return $this->redirectToRoute('app_import_show', ['token' => $token]);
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

    #[Route('/erreurs/correction', name: 'erreurs_correction', methods: ['POST'])]
    public function erreursCorrection(Request $request, RadiogrammeErrorRepository $repository, RadiogrammeNormalizer $normalizer, AuditLogger $audit, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('import', $request->request->getString('_csrf_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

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
            : array_values(array_filter(
                $repository->findBy(['id' => array_filter(array_map(intval(...), $request->request->all('ids'))), 'isResolved' => false]),
                fn (RadiogrammeError $e): bool => $this->scope->autorise($e->getSite())
            ));
        if ($erreurs === []) {
            $this->addFlash('error', 'Aucune ligne concernée : cochez des lignes ou affinez le filtre.');

            return $retour;
        }

        $valides = [];
        $enEchec = 0;
        foreach ($erreurs as $erreur) {
            $donnees = $erreur->getDonnees() ?: $this->record($erreur);
            $donnees[$champ] = $valeur;
            try {
                $valides[] = [$normalizer->toRow($donnees, $erreur->getSite()), $erreur];
            } catch (\InvalidArgumentException $e) {
                $erreur->setDonnees($donnees)->setErrorType($e->getMessage())->setErrorMessage($e->getMessage());
                ++$enEchec;
            }
        }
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

    #[Route('/erreurs/{id}', name: 'erreur_corriger', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function erreurCorriger(RadiogrammeError $erreur, Request $request, RadiogrammeNormalizer $normalizer, AuditLogger $audit, EntityManagerInterface $entityManager): Response
    {
        $this->scope->verifier($erreur->getSite());
        if (!$this->isCsrfTokenValid('import', $request->request->getString('_csrf_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var array<string, string> $record */
        $record = $request->request->all('record');
        try {
            $row = $normalizer->toRow($record, $erreur->getSite());
        } catch (\InvalidArgumentException $e) {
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

    #[Route('/erreurs/{id}/ignorer', name: 'erreur_ignorer', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('import', tokenKey: '_csrf_token')]
    public function erreurIgnorer(RadiogrammeError $erreur, EntityManagerInterface $entityManager): Response
    {
        $this->scope->verifier($erreur->getSite());
        $erreur->setIsResolved(true);
        $entityManager->flush();
        $this->addFlash('success', 'Ligne marquée comme traitée : elle ne sera pas importée.');

        return $this->redirectToRoute('app_import_erreurs');
    }

    #[Route('/erreurs/ignorer', name: 'erreurs_ignorer', methods: ['POST'])]
    #[IsCsrfTokenValid('import', tokenKey: '_csrf_token')]
    public function erreursIgnorer(Request $request, RadiogrammeErrorRepository $repository, EntityManagerInterface $entityManager): Response
    {
        $erreurs = array_values(array_filter(
            $repository->findBy(['id' => array_filter(array_map(intval(...), (array) $request->request->all('ids'))), 'isResolved' => false]),
            fn (RadiogrammeError $e): bool => $this->scope->autorise($e->getSite())
        ));
        foreach ($erreurs as $erreur) {
            $erreur->setIsResolved(true);
        }
        if ($erreurs !== []) {
            $entityManager->flush();
            $this->addFlash('success', \count($erreurs) . ' ligne(s) marquée(s) comme traitée(s).');
        }

        return $this->redirectToRoute('app_import_erreurs', $request->query->all());
    }

    #[IsCsrfTokenValid('import', tokenKey: '_csrf_token')]
    #[Route('/{token}/rejets', name: 'rejets', requirements: self::TOKEN, methods: ['POST'])]
    public function rejets(string $token, AuditLogger $audit, EntityManagerInterface $entityManager): Response
    {
        $enregistres = $this->importer->enregistrerRejets($token);
        if ($enregistres === 0) {
            $this->addFlash('info', 'Les rejets de cet import sont déjà enregistrés.');
        } else {
            $audit->log('import', sprintf('%d ligne(s) rejetée(s) enregistrée(s) pour correction', $enregistres));
            $entityManager->flush();
            $this->addFlash('success', sprintf('%d ligne(s) à corriger sont accessibles dans « Erreurs d\'import ».', $enregistres));
        }

        return $this->redirectToRoute('app_import_erreurs');
    }

    #[Route('/exporter', name: 'exporter', methods: ['GET'])]
    public function exporter(Request $request): Response
    {
        $site = mb_strtoupper(trim($request->query->getString('site')));
        $tranche = $request->query->getString('tranche');
        $tranche = ctype_digit($tranche) ? (int) $tranche : null;

        if ($site !== '') {
            $this->scope->verifier($site);
        }
        set_time_limit(300);
        $suffixe = ($site !== '' ? $site : 'tous-sites') . ($tranche !== null ? '-T' . $tranche : '-toutes-tranches');

        return $this->file($this->importer->exporterBase($site !== '' ? $site : null, $tranche, $site === '' ? $this->scope->sites() : null), sprintf('radiogrammes-%s-%s.xlsx', preg_replace('/\W+/', '', $suffixe), date('Ymd')));
    }

    #[Route('/{token}', name: 'show', requirements: self::TOKEN, methods: ['GET'])]
    public function show(string $token): Response
    {
        $rapport = $this->rapport($token);
        $this->scope->verifier($rapport['site']);

        return $this->render('import/show.html.twig', [
            'token' => $token,
            'rapport' => $rapport,
            'rejets_stockes' => $this->importer->rejetsEnregistres($token),
        ]);
    }

    #[IsCsrfTokenValid('import', tokenKey: '_csrf_token')]
    #[Route('/{token}/confirmer', name: 'confirm', requirements: self::TOKEN, methods: ['POST'])]
    public function confirm(string $token, AuditLogger $audit, EntityManagerInterface $entityManager): Response
    {
        $rapport = $this->rapport($token);
        $this->scope->verifier($rapport['site']);
        if ($rapport['import'] !== null) {
            $this->addFlash('info', 'Cet import a déjà été effectué.');

            return $this->redirectToRoute('app_import_show', ['token' => $token]);
        }

        ini_set('memory_limit', '1G');
        set_time_limit(300);
        $resultat = $this->importer->importer($token);

        $audit->log('import', sprintf('Import %s : %d radiogrammes, %d nouvelle(s) boîte(s)', $rapport['site'], $resultat['radiogrammes'], $resultat['boites']));
        $entityManager->flush();
        $this->addFlash('success', sprintf('Import terminé : %d radiogrammes enregistrés, %d nouvelle(s) boîte(s).', $resultat['radiogrammes'], $resultat['boites']));

        return $this->redirectToRoute('app_import_show', ['token' => $token]);
    }

    #[Route('/{token}/regroupement.xlsx', name: 'export', requirements: self::TOKEN, methods: ['GET'])]
    public function export(string $token): Response
    {
        $rapport = $this->rapport($token);
        $this->scope->verifier($rapport['site']);
        set_time_limit(300);

        return $this->file($this->importer->regrouper($token), sprintf('radiogrammes-%s-%s.xlsx', preg_replace('/\W+/', '', $rapport['site']), date('Ymd')));
    }

    /**
     * @return array<string, mixed>
     */
    private function rapport(string $token): array
    {
        return $this->importer->rapport($token) ?? throw $this->createNotFoundException('Cette analyse a expiré : relancez-la.');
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
        foreach (self::CORRECTION_FIELDS as $champ => $label) {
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

    private function refuser(string $message): Response
    {
        $this->addFlash('error', $message);

        return $this->redirectToRoute('app_import_index');
    }
}
