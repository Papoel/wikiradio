<?php

namespace App\Services;

use League\Csv\Reader;
use App\Entity\Radiogramme;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\RadiogrammeRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Style\SymfonyStyle;
use App\Services\Import\Champs;
use App\Services\Import\RadiogrammeNormalizer;
use App\Services\Import\SuiviErreursImport;
use Exception;
use Throwable;

class ImportDataService
{
    private EntityManagerInterface $entityManager;

    public function __construct(
        private readonly ManagerRegistry $doctrine,
        private readonly RadiogrammeRepository $radiogrammeRepository,
        private readonly RadiogrammeNormalizer $normalizer,
        private readonly SuiviErreursImport $suiviErreurs,
    ) {
        $this->entityManager = $this->manager();
    }

    /** @param list<string> $filenames */
    public function importData(string $folder, array $filenames, SymfonyStyle $style, string $site): void
    {
        $style->title('Importation de la base de données des radiogrammes');
        $startTime = microtime(as_float: true);

        $totalRecords = $this->countTotalRecords($folder, $filenames, ',');
        if ($totalRecords === 0) {
            $style->warning('Aucun enregistrement trouvé dans les fichiers CSV.');
            return;
        }
        $style->text(sprintf('Importation de %d radiogrammes...', $totalRecords));

        $progressBar = $style->createProgressBar($totalRecords);
        $progressBar->setFormat(
            "%current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s% %memory:6s% | %message%"
        );
        $progressBar->setMessage('Démarrage de l\'importation...');
        $progressBar->start();

        $this->suiviErreurs->raz();
        $compteurs = ['importes' => 0, 'maj' => 0, 'erreurs' => 0, 'traites' => 0];
        $etat = ['vues' => [], 'importees' => [], 'lot' => []];

        foreach ($filenames as $filename) {
            $this->importerFichier($folder . '/' . $filename, $filename, $site, $compteurs, $etat, $style, $progressBar);
        }

        // Vérifier le nombre réel d'enregistrements dans la base de données
        $actualCount = $this->radiogrammeRepository->count([]);

        // Persister les erreurs dans la table RadiogrammeError
        $this->suiviErreurs->persister($style);

        $progressBar->finish();
        $style->newLine(2);

        $style->success(sprintf(
            'Importation terminée en %s avec %d radiogrammes importés, %d mis à jour et %d erreurs sur %d enregistrements traités.',
            $this->getExecutionTime($startTime),
            $compteurs['importes'],
            $compteurs['maj'],
            $compteurs['erreurs'],
            $compteurs['traites']
        ));
        $style->text(sprintf('Nombre réel de radiogrammes en base de données: %d', $actualCount));
        $style->text(sprintf('Nombre de radiogrammes uniques importés avec succès: %d', count($etat['importees'])));
    }

    /**
     * Lit un fichier CSV et traite chaque ligne.
     *
     * @param array{importes: int, maj: int, erreurs: int, traites: int}                                     $compteurs
     * @param array{vues: array<string, int>, importees: array<string, true>, lot: list<array{record: array<string, mixed>, radiogramme: Radiogramme}>} $etat
     */
    private function importerFichier(string $filePath, string $filename, string $site, array &$compteurs, array &$etat, SymfonyStyle $style, ProgressBar $progressBar): void
    {
        if (!file_exists($filePath)) {
            $style->error('Le fichier ' . $filePath . ' n\'existe pas.');
            return;
        }

        $reader = Reader::createFromPath(path: $filePath, open_mode: 'r')
            ->setDelimiter(delimiter: ',')
            ->setHeaderOffset(offset: 0)
        ;

        // Normaliser les en-têtes hétérogènes vers les clés canoniques
        $columnMap = $this->normalizer->columnMap($reader->getHeader());
        $ignoredColumns = array_diff($reader->getHeader(), array_keys($columnMap));
        if ($ignoredColumns !== []) {
            $style->note(sprintf(
                '%s : %d colonnes mappées, colonnes ignorées : %s',
                $filename,
                count($columnMap),
                implode(', ', $ignoredColumns)
            ));
        }

        foreach ($reader->getRecords() as $index => $record) {
            ++$compteurs['traites'];
            $record = $this->remapRecord($record, $columnMap);
            $record['site'] = $site;
            $this->traiterRecord($record, is_int($index) ? $index : 0, $compteurs, $etat, $style, $progressBar);
            $progressBar->advance();
        }

        if ($etat['lot'] !== []) {
            $this->bulkInsertRadiogrammes($etat['lot'], $style, $progressBar);
            $etat['lot'] = [];
        }
    }

    /**
     * Traite une ligne normalisée : doublons, création/mise à jour, insertion par lot.
     *
     * @param array<string, mixed>                                                                          $record
     * @param array{importes: int, maj: int, erreurs: int, traites: int}                                     $compteurs
     * @param array{vues: array<string, int>, importees: array<string, true>, lot: list<array{record: array<string, mixed>, radiogramme: Radiogramme}>} $etat
     */
    private function traiterRecord(array $record, int $index, array &$compteurs, array &$etat, SymfonyStyle $style, ProgressBar $progressBar): void
    {
        try {
            // S'assurer que l'EntityManager est ouvert
            if (!$this->isEntityManagerOpen()) {
                $this->resetEntityManager();
            }

            // Supprimer les valeurs nulles du tableau $record
            $record = array_filter($record, fn($value) => $value !== null);

            // Générer la valeur unique pour vérifier les doublons dans le même lot
            $uniqueValue = $this->normalizer->valeurUnique($record);

            if (isset($etat['vues'][$uniqueValue])) {
                // C'est un doublon dans le fichier CSV lui-même
                $this->suiviErreurs->noter(
                    $record,
                    new Exception(sprintf('Doublon détecté dans le fichier CSV: Lignes %d, %d.', $etat['vues'][$uniqueValue] + 1, $index + 1)),
                    $progressBar,
                    'Erreur de doublon dans le CSV'
                );
                ++$compteurs['erreurs'];
                return;
            }
            $etat['vues'][$uniqueValue] = $index;

            // Créer ou mettre à jour le radiogramme
            $result = $this->createOrUpdateRadiogramme($record);

            // On garde le record source pour diagnostiquer un échec de lot
            $etat['lot'][] = ['record' => $record, 'radiogramme' => $result['radiogramme']];

            $result['isNew'] ? ++$compteurs['importes'] : ++$compteurs['maj'];
            $progressBar->setMessage(sprintf(
                '%s du radiogramme %s',
                $result['isNew'] ? 'Importation' : 'Mise à jour',
                Champs::texte($record, 'tranche') ?? $index
            ));
            $etat['importees'][$uniqueValue] = true;

            // Traiter par lots pour économiser la mémoire
            if (count($etat['lot']) >= 20) {
                $this->bulkInsertRadiogrammes($etat['lot'], $style, $progressBar);
                $etat['lot'] = [];
            }
        } catch (Exception $e) {
            // Capturer l'erreur et l'ajouter à la liste des erreurs
            $this->suiviErreurs->noter($record, $e, $progressBar);
            ++$compteurs['erreurs'];

            // En cas d'erreur, réinitialiser l'EntityManager
            if (strpos($e->getMessage(), 'EntityManager is closed') !== false) {
                $this->resetEntityManager();
            }
        }
    }

    /**
     * Vérifie si l'EntityManager est ouvert et utilisable
     */
    private function isEntityManagerOpen(): bool
    {
        try {
            // Une opération simple qui échouera si l'EntityManager est fermé
            $this->entityManager->getRepository(Radiogramme::class);
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Réinitialise l'EntityManager
     */
    private function resetEntityManager(): void
    {
        try {
            // Récupérer une nouvelle instance de l'EntityManager depuis le registry
            $this->doctrine->resetManager();
        } catch (Throwable $e) {
            // Le manager courant sera remplacé ci-dessous dans tous les cas
        }
        $this->entityManager = $this->manager();
    }

    /** Le manager Doctrine de cette application est toujours un EntityManager ORM. */
    private function manager(): EntityManagerInterface
    {
        $manager = $this->doctrine->getManager();
        assert($manager instanceof EntityManagerInterface);

        return $manager;
    }

    /**
     * Valeur scalaire d'une ligne CSV, normalisée en chaîne ou null.
     *
     * @param array<array-key, mixed> $record
     * @param array<string, string> $columnMap
     * @return array<string, mixed>
     */
    private function remapRecord(array $record, array $columnMap): array
    {
        $normalized = [];
        foreach ($record as $key => $value) {
            if (is_string($key) && isset($columnMap[$key])) {
                $normalized[$columnMap[$key]] = is_string($value) ? trim($value) : $value;
            }
        }

        return $normalized;
    }

    /**
     * Compte le nombre total d'enregistrements dans tous les fichiers CSV
     */
    /** @param list<string> $filenames */
    private function countTotalRecords(string $folder, array $filenames, string $delimiter): int
    {
        $totalCount = 0;

        foreach ($filenames as $filename) {
            $filePath = $folder . '/' . $filename;

            if (!file_exists($filePath)) {
                continue;
            }

            $reader = Reader::createFromPath(path: $filePath, open_mode: 'r')
                ->setDelimiter(delimiter: $delimiter)
                ->setHeaderOffset(offset: 0)
            ;

            $totalCount += count($reader);
        }

        return $totalCount;
    }

    /**
     * Crée ou met à jour un radiogramme à partir des données du CSV
     *
     * @param array<string, mixed> $record
     *
     * @return array{radiogramme: Radiogramme, isNew: bool}
     */
    private function createOrUpdateRadiogramme(array $record): array
    {
        // Générer la valeur unique pour vérifier si le radiogramme existe déjà
        $uniqueValue = $this->normalizer->valeurUnique($record);

        // Vérifier si un radiogramme avec cette valeur unique existe déjà
        $existingRadiogramme = $this->radiogrammeRepository->findOneBy(['uniqueValue' => $uniqueValue]);

        $radiogramme = $existingRadiogramme ?? new Radiogramme();
        $isNew = $existingRadiogramme === null;

        // Vérifier si la date est valide avant de continuer
        $dateString = Champs::texte($record, 'date');
        $date = null;
        $dateError = false;

        if ($dateString !== null && $dateString !== '') {
            [$date, $dateError] = $this->normalizer->parseDate($dateString);
        }

        // Si la date est invalide, ajouter à la table des erreurs au lieu d'importer
        if ($dateError) {
            throw new Exception("Format de date invalide: {$dateString}");
        }

        // Définir les propriétés du radiogramme
        // tranche doit être numérique : les lignes de commentaire ou les
        // valeurs aberrantes partent dans la table des erreurs
        $tranche = Champs::texte($record, 'tranche');
        if ($tranche === null || !is_numeric($tranche)) {
            throw new Exception('Tranche invalide ou non numérique: ' . ($tranche ?? 'vide'));
        }
        $radiogramme->setSite(Champs::texte($record, 'site') ?? '');
        $radiogramme->setTranche((int) $tranche);
        $radiogramme->setSysteme(Champs::texte($record, 'systeme') ?? '');
        $radiogramme->setLigne(Champs::texte($record, 'ligne'));
        $radiogramme->setBigramme(Champs::texte($record, 'bigramme'));
        $radiogramme->setPp(Champs::texte($record, 'pp'));
        $radiogramme->setIso(Champs::texte($record, 'iso'));
        $radiogramme->setRepere(Champs::texte($record, 'repere'));
        $radiogramme->setVisite(Champs::texte($record, 'visite'));
        $radiogramme->setTraversee(Champs::texte($record, 'traversee') ?? '');
        $radiogramme->setArmoire(Champs::texte($record, 'armoire'));
        $radiogramme->setEtagere(Champs::texte($record, 'etagere'));
        $radiogramme->setBoite(Champs::texte($record, 'boite'));
        $radiogramme->setOi(Champs::texte($record, 'oi'));
        $radiogramme->setDate($date);
        $radiogramme->setRf(Champs::texte($record, 'rf'));
        $radiogramme->setIsIps(filter_var($record['isIps'] ?? false, FILTER_VALIDATE_BOOLEAN));
        $radiogramme->setIsQs(filter_var($record['isQs'] ?? false, FILTER_VALIDATE_BOOLEAN));
        $radiogramme->setCpp(Champs::texte($record, 'cpp'));
        $radiogramme->setCsp(Champs::texte($record, 'csp'));
        $radiogramme->setCommande(Champs::texte($record, 'commande'));

        // Gérer le champ titulaire qui ne peut pas être null
        $radiogramme->setTitulaire(($titulaire = Champs::texte($record, 'titulaire')) !== null && $titulaire !== '' ? $titulaire : 'Non spécifié');

        $radiogramme->setObservation(Champs::texte($record, 'observation'));

        // Définir explicitement la valeur unique
        $radiogramme->setUniqueValue($uniqueValue);

        return [
            'radiogramme' => $radiogramme,
            'isNew' => $isNew
        ];
    }

    private function getExecutionTime(int|float $startTime): string
    {
        $endTime = microtime(as_float: true); // Temps de fin de l'exécution
        $totalTime = round(num: $endTime - $startTime, precision: 2); // Temps total d'exécution arrondi à deux décimales

        if ($totalTime < 60) {
            return $totalTime . ' secondes';
        }

        $minutes = floor($totalTime / 60);
        $seconds = $totalTime % 60;

        return $minutes . ' minutes et ' . $seconds . ' secondes';
    }

    /**
     * Insère les radiogrammes par lots pour optimiser la mémoire.
     * En cas d'échec du lot, chaque enregistrement est retenté isolément
     * pour identifier et enregistrer précisément les lignes fautives.
     *
     * @param array<array{record: array<string, mixed>, radiogramme: Radiogramme}> $items
     * @param SymfonyStyle $style Interface pour afficher la progression
     * @param ProgressBar|null $progressBar Barre de progression (optionnelle)
     */
    private function bulkInsertRadiogrammes(array $items, SymfonyStyle $style, ?ProgressBar $progressBar = null): void
    {
        if (empty($items)) {
            return;
        }

        try {
            // Vérifier que l'EntityManager est ouvert
            if (!$this->isEntityManagerOpen()) {
                $this->resetEntityManager();
            }

            foreach ($items as $item) {
                $this->entityManager->persist($item['radiogramme']);
            }

            $this->entityManager->flush();
            $this->entityManager->clear(); // Libérer la mémoire

            // Libérer la mémoire explicitement
            gc_collect_cycles();
        } catch (Exception $e) {
            // Le lot a échoué : insertion isolée de chaque enregistrement
            $this->resetEntityManager();
            $bar = $progressBar ?? $style->createProgressBar();

            foreach ($items as $item) {
                try {
                    $this->entityManager->persist($item['radiogramme']);
                    $this->entityManager->flush();
                } catch (Exception $itemException) {
                    $this->suiviErreurs->noter($item['record'], $itemException, $bar);
                    $this->resetEntityManager();
                }
            }

            $this->entityManager->clear();
            gc_collect_cycles();
        }
    }
}
