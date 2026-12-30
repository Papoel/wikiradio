<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Services\BoiteSynchronizer;
use Doctrine\DBAL\Connection;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use RuntimeException;

/**
 * Import en deux temps : l'analyse prépare les lignes valides dans un dossier de travail,
 * la confirmation les écrit en base par lots.
 *
 * @SuppressWarnings(PHPMD.TooManyPublicMethods) façade de l'import : ses méthodes publiques sont l'API du contrôleur
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) orchestre lecteur, normalizer, écriture SQL et système de fichiers
 */
class RadiogrammeImporter
{
    private const BATCH = 500;

    /** Nom de colonne du fichier regroupé => champ. */
    private const EXPORT_COLUMNS = [
        'site' => 'site', 'tranche' => 'tranche', 'systeme' => 'systeme', 'ligne' => 'ligne', 'bigramme' => 'bigramme',
        'PP' => 'pp', 'iso' => 'iso', 'repere' => 'repere', 'visite' => 'visite', 'traversee' => 'traversee',
        'armoire' => 'armoire', 'etagere' => 'etagere', 'boite' => 'boite', 'oi' => 'oi', 'date' => 'date', 'RF' => 'rf',
        'IPS' => 'isIps', 'QS' => 'isQs', 'CSP' => 'csp', 'CPP' => 'cpp', 'Commande' => 'commande',
        'titulaire' => 'titulaire', 'Observations' => 'observation', 'fichier source' => 'fichier',
    ];

    public function __construct(
        private readonly Connection $connection,
        private readonly SpreadsheetReader $reader,
        private readonly RadiogrammeNormalizer $normalizer,
        private readonly RadiogrammeEcriture $ecriture,
        private readonly BoiteSynchronizer $boites,
        #[Autowire('%kernel.project_dir%/var/imports/%kernel.environment%')]
        private readonly string $workDir,
        #[Autowire('%env(default:app.datas_dir:DATAS_DIR)%')]
        private readonly string $datasDir,
    ) {
    }

    /** Dossier du serveur lu par le bouton « Analyser le dossier datas/ ». */
    public function datasPath(): string
    {
        return $this->datasDir;
    }

    /**
     * @return array<string, string> chemin => nom affiché, pour les fichiers déposés dans datas/
     */
    public function datasFiles(): array
    {
        if (!is_dir($this->datasDir)) {
            return [];
        }
        $files = [];
        foreach ((new Finder())->files()->in($this->datasDir)->name('/\.(csv|xlsx?)$/i') as $file) {
            $files[$file->getPathname()] = $file->getRelativePathname();
        }
        // Même ordre que la commande d'import : en cas de doublon, la première ligne lue est gardée.
        asort($files, \SORT_STRING);

        return $files;
    }

    /**
     * Vérifie chaque fichier par rapport au modèle, sans rien écrire en base.
     *
     * @param array<string, string> $files chemin => nom affiché
     *
     * @return string identifiant de l'import
     */
    public function analyser(array $files, string $site): string
    {
        $this->purger();
        $token = bin2hex(random_bytes(16));
        (new Filesystem())->mkdir($dir = $this->workDir . '/' . $token);

        $analyse = new AnalyseEnCours($dir, $site, $this->connection);
        foreach ($files as $path => $name) {
            $analyse->fichier($path, $name, $this->reader, $this->normalizer);
        }

        $rapport = $analyse->clore();
        $this->enregistrer($token, $rapport);
        // Les lignes rejetées sont tout de suite rangées dans radiogrammes_errors
        // pour être corrigées depuis la page « Erreurs d'import ».
        if ($analyse->nombreRejets() > 0) {
            $this->enregistrerRejets($token);
        }

        return $token;
    }

    /**
     * @return array{site: string, totaux?: array<string, int>, import?: array{date: string, radiogrammes: int, boites: int}|null}|null
     */
    public function rapport(string $token): ?array
    {
        $file = $this->workDir . '/' . $token . '/rapport.json';
        if (!is_file($file)) {
            return null;
        }
        $rapport = json_decode((string) file_get_contents($file), true);
        /** @var array{site: string, totaux?: array<string, int>, import?: array{date: string, radiogrammes: int, boites: int}|null}|null $rapport */

        return is_array($rapport) ? $rapport : null;
    }

    /**
     * Écrit les lignes analysées : les soudures déjà connues sont mises à jour.
     *
     * @return array{radiogrammes: int, boites: int}
     */
    public function importer(string $token): array
    {
        $rapport = $this->rapport($token);
        $total = $this->connection->transactional(function () use ($token): int {
            $lot = [];
            $total = 0;
            foreach ($this->lignes($token, 'lignes') as $row) {
                unset($row['fichier']);
                $lot[] = $row;
                if (\count($lot) === self::BATCH) {
                    $total += $this->ecriture->ecrire($lot);
                    $lot = [];
                }
            }

            return $total + $this->ecriture->ecrire($lot);
        });
        $boites = $this->boites->synchroniser();

        $rapport['import'] = ['date' => date('c'), 'radiogrammes' => $total, 'boites' => $boites['creees']];
        $this->enregistrer($token, $rapport);

        return ['radiogrammes' => $total, 'boites' => $boites['creees']];
    }

    /**
     * Fichier Excel unique : une feuille avec toutes les soudures sans doublon, une avec les rejets.
     *
     * @return string chemin du fichier généré
     */
    public function regrouper(string $token): string
    {
        $path = $this->workDir . '/' . $token . '/regroupement.xlsx';
        $writer = new Writer();
        $writer->openToFile($path);
        // Les textes commençant par « = » ne doivent pas devenir des formules.
        /** @param array<int, mixed> $values */
        $line = static fn (array $values): Row => new Row(array_map(
            static fn (mixed $valeur): Cell => Cell::fromValue(is_scalar($valeur) || $valeur === null ? $valeur : null, detectFormulas: false),
            array_values($values)
        ));

        $writer->getCurrentSheet()->setName('Radiogrammes');
        $writer->addRow($line(array_keys(self::EXPORT_COLUMNS)));
        foreach ($this->lignes($token, 'lignes') as $row) {
            $writer->addRow($line(array_map(static fn (string $champ): mixed => $row[$champ] ?? '', array_values(self::EXPORT_COLUMNS))));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName('Rejets');
        $writer->addRow($line(['fichier', 'ligne', 'motif', 'contenu']));
        foreach ($this->lignes($token, 'rejets') as $rejet) {
            $writer->addRow($line([$rejet['fichier'], $rejet['ligne'], $rejet['motif'], $rejet['contenu']]));
        }
        $writer->close();

        return $path;
    }

    /**
     * Enregistre les lignes rejetées dans radiogrammes_errors pour correction depuis l'application.
     * Idempotent pour un même import ; les erreurs non résolues déjà enregistrées
     * pour la même ligne du même fichier sont remplacées.
     *
     * @return int nombre de rejets enregistrés (0 si déjà fait pour cet import)
     */
    public function enregistrerRejets(string $token): int
    {
        $rapport = $this->rapport($token) ?? throw new RuntimeException('Import inconnu.');

        return $this->ecriture->enregistrerRejets($token, $rapport['site'], $this->lignes($token, 'rejets'));
    }

    /**
     * Indique si les rejets de l'import ont déjà été enregistrés pour correction.
     */
    public function rejetsEnregistres(string $token): bool
    {
        return $this->ecriture->rejetsEnregistres($token);
    }

    /**
     * Insère des lignes corrigées manuellement (page Erreurs) et met le registre des boîtes à jour.
     *
     * @param list<array<string, mixed>> $rows lignes produites par RadiogrammeNormalizer::toRow()
     */
    public function insererLignes(array $rows): void
    {
        $this->ecriture->insererLignes($rows);
    }

    /**
     * @param array<string, mixed> $row ligne produite par RadiogrammeNormalizer::toRow()
     */
    public function insererLigne(array $row): void
    {
        $this->ecriture->insererLigne($row);
    }

    /**
     * Exporte les radiogrammes de la base au même format que le fichier regroupé.
     *
     * @return string chemin du fichier généré
     */
    /**
     * @param list<string>|null $sites périmètre quand $site est null ([] = rien)
     */
    public function exporterBase(?string $site, ?int $tranche, ?array $sites = null): string
    {
        [$sql, $params] = self::requeteExport($site, $tranche, $sites);

        (new Filesystem())->mkdir($this->workDir);
        $path = $this->workDir . '/export-' . bin2hex(random_bytes(8)) . '.xlsx';
        $writer = new Writer();
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Radiogrammes');
        $writer->addRow(self::ligneExport(array_keys(self::EXPORT_COLUMNS)));
        $requete = $this->connection->executeQuery($sql, $params);
        while (($row = $requete->fetchAssociative()) !== false) {
            $writer->addRow(self::ligneExport(self::valeursExport($row)));
        }
        $writer->close();

        return $path;
    }

    /**
     * Requête de lecture des radiogrammes pour l'export.
     *
     * @param list<string>|null $sites périmètre quand $site est null ([] = rien)
     *
     * @return array{0: string, 1: list<int|string>}
     */
    private static function requeteExport(?string $site, ?int $tranche, ?array $sites): array
    {
        $conditions = [];
        $params = [];
        if ($site !== null && $site !== '') {
            $conditions[] = 'site = ?';
            $params[] = $site;
        } elseif ($sites !== null) {
            $conditions[] = $sites === [] ? '0' : 'site IN (' . implode(',', array_fill(0, \count($sites), '?')) . ')';
            array_push($params, ...$sites);
        }
        if ($tranche !== null) {
            $conditions[] = 'tranche = ?';
            $params[] = $tranche;
        }

        $sql = 'SELECT * FROM radiogrammes';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        return [$sql . ' ORDER BY site, tranche, boite, repere', $params];
    }

    /**
     * Valeurs d'une ligne de base dans l'ordre des colonnes d'export.
     *
     * @param array<string, mixed> $row
     *
     * @return list<mixed>
     */
    private static function valeursExport(array $row): array
    {
        return array_map(
            static fn (string $champ): mixed => match ($champ) {
                'isIps' => is_numeric($row['is_ips'] ?? null) ? (int) $row['is_ips'] : 0,
                'isQs' => is_numeric($row['is_qs'] ?? null) ? (int) $row['is_qs'] : 0,
                'fichier' => '',
                default => $row[$champ] ?? '',
            },
            array_values(self::EXPORT_COLUMNS)
        );
    }

    /** Ligne XLSX : les textes commençant par « = » ne doivent pas devenir des formules. */
    /** @param array<int, mixed> $values */
    private static function ligneExport(array $values): Row
    {
        return new Row(array_map(
            static fn (mixed $valeur): Cell => Cell::fromValue(is_scalar($valeur) || $valeur === null ? $valeur : null, detectFormulas: false),
            array_values($values)
        ));
    }

    /**
     * @return iterable<array<string, mixed>>
     */
    private function lignes(string $token, string $nom): iterable
    {
        $handle = fopen($this->workDir . '/' . $token . '/' . $nom . '.jsonl', 'r');
        if ($handle === false) {
            return;
        }
        try {
            while (($line = fgets($handle)) !== false) {
                $ligne = json_decode($line, true, flags: \JSON_THROW_ON_ERROR);
                if (is_array($ligne)) {
                    /** @var array<string, mixed> $ligne */
                    yield $ligne;
                }
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param array<string, mixed> $rapport
     */
    private function enregistrer(string $token, array $rapport): void
    {
        file_put_contents($this->workDir . '/' . $token . '/rapport.json', json_encode($rapport, \JSON_INVALID_UTF8_SUBSTITUTE | \JSON_THROW_ON_ERROR));
    }

    /** Supprime les dossiers de travail et les exports de plus d'un jour. */
    private function purger(): void
    {
        if (!is_dir($this->workDir)) {
            return;
        }
        $filesystem = new Filesystem();
        $anciens = iterator_to_array((new Finder())->directories()->in($this->workDir)->depth(0)->date('< 1 day ago'));
        $anciens = array_merge($anciens, iterator_to_array(
            (new Finder())->files()->in($this->workDir)->depth(0)->name('export-*.xlsx')->date('< 1 day ago')
        ));
        $filesystem->remove($anciens);
    }
}
