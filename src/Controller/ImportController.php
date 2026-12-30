<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\RadiogrammeErrorRepository;
use App\Repository\RadiogrammeRepository;
use App\Services\AuditLogger;
use App\Services\Import\RadiogrammeImporter;
use App\Services\SiteScope;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Cycle de vie d'un import web : dépôt des fichiers, analyse, aperçu,
 * confirmation, export regroupé et export de la base.
 */
#[Route('/imports', name: 'app_import_')]
#[IsGranted('ROLE_ADMIN')]
class ImportController extends AbstractController
{
    private const TOKEN = ['token' => '[a-f0-9]{32}'];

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
        [$site, $refus] = $this->siteDemande($request);
        if ($refus !== null || $site === null) {
            return $refus ?? $this->redirectToRoute('app_import_index');
        }

        // Les classeurs Excel volumineux dépassent les limites d'une requête ordinaire.
        ini_set('memory_limit', '1G');
        set_time_limit(300);

        $depuisDatas = $request->request->getString('source') === 'datas';
        [$files, $refus] = $this->collecterFichiers($request, $depuisDatas);
        if ($refus !== null) {
            return $refus;
        }

        $token = $this->importer->analyser($files, $site);
        if (!$depuisDatas) {
            array_map(unlink(...), array_keys($files));
        }
        $rejetees = (int) ($this->importer->rapport($token)['totaux']['rejetees'] ?? 0);
        if ($rejetees > 0) {
            $this->addFlash('info', sprintf('%d ligne(s) rejetée(s) sont déjà dans « Erreurs à corriger ».', $rejetees));
        }

        return $this->redirectToRoute('app_import_show', ['token' => $token]);
    }

    #[IsCsrfTokenValid('import', tokenKey: '_csrf_token')]
    #[Route('/{token}/rejets', name: 'rejets', requirements: self::TOKEN, methods: ['POST'])]
    public function rejets(string $token, AuditLogger $audit, EntityManagerInterface $entityManager): Response
    {
        $enregistres = $this->importer->enregistrerRejets($token);
        if ($enregistres === 0) {
            $this->addFlash('info', 'Les rejets de cet import sont déjà enregistrés.');

            return $this->redirectToRoute('app_import_erreurs');
        }
        $audit->log('import', sprintf('%d ligne(s) rejetée(s) enregistrée(s) pour correction', $enregistres));
        $entityManager->flush();
        $this->addFlash('success', sprintf('%d ligne(s) à corriger sont accessibles dans « Erreurs d\'import ».', $enregistres));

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

        $fichier = $this->importer->exporterBase($site !== '' ? $site : null, $tranche, $site === '' ? $this->scope->sites() : null);
        $nom = sprintf('radiogrammes-%s-%s.xlsx', preg_replace('/\W+/', '', $suffixe), date('Ymd'));

        return $this->file($fichier, $nom);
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
        if (($rapport['import'] ?? null) !== null) {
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
     * Validation de la demande d'import : taille, jeton CSRF, site autorisé.
     *
     * @return array{0: ?string, 1: ?Response} site validé et refus éventuel
     */
    private function siteDemande(Request $request): array
    {
        // Au-delà de post_max_size, PHP vide la requête : le jeton CSRF disparaît avec.
        $tailleEnvoyee = is_numeric($request->server->get('CONTENT_LENGTH')) ? (int) $request->server->get('CONTENT_LENGTH') : 0;
        if ($request->request->count() === 0 && $tailleEnvoyee > 0) {
            return [null, $this->refuser('Envoi trop volumineux pour le serveur (limite : ' . ini_get('post_max_size') . ').')];
        }
        if (!$this->isCsrfTokenValid('import', $request->request->getString('_csrf_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $site = mb_strtoupper(trim($request->request->getString('site')));
        if ($site === '' || mb_strlen($site) > 50) {
            return [null, $this->refuser('Indiquez le site d\'origine des données.')];
        }
        $this->scope->verifier($site);

        return [$site, null];
    }

    /**
     * Fichiers à analyser : ceux du dossier datas, ou les uploads re-suffixés
     * pour que le lecteur choisisse le bon format.
     *
     * @return array{0: array<string, string>, 1: ?Response} fichiers (chemin => nom) et refus éventuel
     */
    private function collecterFichiers(Request $request, bool $depuisDatas): array
    {
        if ($depuisDatas) {
            $files = $this->importer->datasFiles();

            return [$files, $files === [] ? $this->refuser('Sélectionnez au moins un fichier.') : null];
        }

        $files = [];
        /** @var UploadedFile $upload */
        foreach ($request->files->all('fichiers') as $upload) {
            $name = basename($upload->getClientOriginalName());
            if (!$upload->isValid()) {
                return [[], $this->refuser("{$name} : {$upload->getErrorMessage()}")];
            }
            // Le lecteur choisit le format d'après l'extension : on la conserve.
            $suffixe = match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
                'csv' => '.csv',
                'xls' => '.xls',
                'xlsx' => '.xlsx',
                default => null,
            };
            if ($suffixe === null) {
                return [[], $this->refuser("{$name} : seuls les fichiers .xls, .xlsx et .csv sont acceptés.")];
            }
            $path = $upload->getPathname() . $suffixe;
            copy($upload->getPathname(), $path);
            $files[$path] = $name;
        }

        return [$files, $files === [] ? $this->refuser('Sélectionnez au moins un fichier.') : null];
    }

    /**
     * @return array{site: string, totaux?: array<string, int>, import?: array{date: string, radiogrammes: int, boites: int}|null}
     */
    private function rapport(string $token): array
    {
        return $this->importer->rapport($token) ?? throw $this->createNotFoundException('Cette analyse a expiré : relancez-la.');
    }

    private function refuser(string $message): Response
    {
        $this->addFlash('error', $message);

        return $this->redirectToRoute('app_import_index');
    }
}
