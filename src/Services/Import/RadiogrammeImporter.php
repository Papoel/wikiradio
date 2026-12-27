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

/**
 * Import en deux temps : l'analyse prépare les lignes valides dans un dossier de travail,
 * la confirmation les écrit en base par lots.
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

        $existantes = array_flip($this->connection->fetchFirstColumn('SELECT unique_value FROM radiogrammes WHERE site = ?', [$site]));
        $boitesExistantes = array_flip(array_map('mb_strtoupper', $this->connection->fetchFirstColumn('SELECT numero FROM boites WHERE site = ?', [$site])));

        $rows = fopen($dir . '/lignes.jsonl', 'w');
        $rejets = fopen($dir . '/rejets.jsonl', 'w');
        $vues = [];
        $boitesNouvelles = [];
        $rapport = ['site' => $site, 'import' => null, 'fichiers' => [], 'motifs' => [], 'exemples' => []];
        $totaux = ['lignes' => 0, 'nouvelles' => 0, 'existantes' => 0, 'rejetees' => 0, 'doublons' => 0];

        foreach ($files as $path => $name) {
            $fichier = ['nom' => $name, 'lignes' => 0, 'valides' => 0, 'rejetees' => 0, 'doublons' => 0, 'manquantes' => [], 'ignorees' => [], 'erreur' => null];
            try {
                $contenu = $this->reader->read($path);
                $map = $this->normalizer->columnMap($contenu['headers']);
                if ($contenu['headers'] === []) {
                    $fichier['erreur'] = 'Aucune ligne d\'en-tête trouvée';
                } else {
                    $fichier['manquantes'] = array_values(array_diff_key(RadiogrammeNormalizer::REQUIRED, array_flip($map)));
                    $fichier['ignorees'] = array_values(array_filter(
                        array_diff($contenu['headers'], array_keys($map)),
                        static fn (string $h): bool => !str_starts_with($h, 'col_') && !str_starts_with($h, '?')
                    ));
                }
            } catch (\Throwable $e) {
                $fichier['erreur'] = 'Fichier illisible : ' . $e->getMessage();
            }
            if ($fichier['erreur'] !== null || $fichier['manquantes'] !== []) {
                $rapport['fichiers'][] = $fichier;
                continue;
            }

            foreach ($contenu['lines'] as [$numero, $valeurs]) {
                ++$fichier['lignes'];
                $record = [];
                foreach ($map as $header => $champ) {
                    $record[$champ] = $valeurs[$header];
                }
                try {
                    $row = $this->normalizer->toRow($record, $site);
                } catch (\InvalidArgumentException $e) {
                    ++$fichier['rejetees'];
                    $motif = $e->getMessage();
                    $rapport['motifs'][$motif] = ($rapport['motifs'][$motif] ?? 0) + 1;
                    $rejet = ['fichier' => $name, 'ligne' => $numero, 'motif' => $motif, 'contenu' => implode(' | ', array_filter($record, static fn (string $v): bool => $v !== '')), 'donnees' => $record];
                    if (\count($rapport['exemples']) < 15) {
                        $rapport['exemples'][] = $rejet;
                    }
                    fwrite($rejets, json_encode($rejet, \JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
                    continue;
                }

                if (isset($vues[$row['uniqueValue']])) {
                    ++$fichier['doublons'];
                    continue;
                }
                $vues[$row['uniqueValue']] = true;
                ++$fichier['valides'];
                isset($existantes[$row['uniqueValue']]) ? ++$totaux['existantes'] : ++$totaux['nouvelles'];
                $boite = mb_strtoupper((string) $row['boite']);
                if ($boite !== '' && !isset($boitesExistantes[$boite])) {
                    $boitesNouvelles[$boite] = true;
                }
                fwrite($rows, json_encode($row + ['fichier' => $name], \JSON_INVALID_UTF8_SUBSTITUTE | \JSON_THROW_ON_ERROR) . "\n");
            }
            foreach (['lignes', 'rejetees', 'doublons'] as $cle) {
                $totaux[$cle] += $fichier[$cle];
            }
            $rapport['fichiers'][] = $fichier;
        }
        fclose($rows);
        fclose($rejets);

        arsort($rapport['motifs']);
        $rapport['totaux'] = $totaux + ['boites_nouvelles' => \count($boitesNouvelles)];
        $this->enregistrer($token, $rapport);
        // Les lignes rejetées sont tout de suite rangées dans radiogrammes_errors
        // pour être corrigées depuis la page « Erreurs d'import ».
        if ($totaux['rejetees'] > 0) {
            $this->enregistrerRejets($token);
        }

        return $token;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function rapport(string $token): ?array
    {
        $file = $this->workDir . '/' . $token . '/rapport.json';

        return is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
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
                    $total += $this->ecrire($lot);
                    $lot = [];
                }
            }

            return $total + $this->ecrire($lot);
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
        $line = static fn (array $values): Row => new Row(array_map(
            static fn (mixed $v): Cell => Cell::fromValue($v, detectFormulas: false),
            $values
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
        $rapport = $this->rapport($token) ?? throw new \RuntimeException('Import inconnu.');
        if ((int) $this->connection->fetchOne('SELECT COUNT(*) FROM radiogrammes_errors WHERE import_token = ?', [$token]) > 0) {
            return 0;
        }

        $rejets = iterator_to_array($this->lignes($token, 'rejets'), false);
        if ($rejets === []) {
            return 0;
        }

        $parFichier = [];
        foreach ($rejets as $rejet) {
            $parFichier[$rejet['fichier']][] = (int) $rejet['ligne'];
        }
        foreach ($parFichier as $fichier => $numeros) {
            $this->connection->executeStatement(
                'DELETE FROM radiogrammes_errors WHERE is_resolved = 0 AND site = ? AND fichier = ? AND ligne_source IN (' . implode(',', array_fill(0, \count($numeros), '?')) . ')',
                [$rapport['site'], $fichier, ...$numeros]
            );
        }

        $now = date('Y-m-d H:i:s');
        $lot = [];
        $total = 0;
        foreach ($rejets as $rejet) {
            $donnees = $rejet['donnees'] ?? [];
            $tranche = trim((string) ($donnees['tranche'] ?? ''));
            $lot[] = [
                'site' => $rapport['site'],
                'tranche' => is_numeric($tranche) ? (int) $tranche : 0,
                'systeme' => mb_substr((string) ($donnees['systeme'] ?? ''), 0, 12),
                'repere' => mb_substr((string) ($donnees['repere'] ?? ''), 0, 64),
                'traversee' => mb_substr((string) ($donnees['traversee'] ?? ''), 0, 20) ?: null,
                'boite' => mb_substr((string) ($donnees['boite'] ?? ''), 0, 20) ?: null,
                'titulaire' => mb_substr((string) ($donnees['titulaire'] ?? ''), 0, 255),
                'is_ips' => (int) filter_var($donnees['isIps'] ?? false, \FILTER_VALIDATE_BOOLEAN),
                'is_qs' => (int) filter_var($donnees['isQs'] ?? false, \FILTER_VALIDATE_BOOLEAN),
                'error_type' => mb_substr($rejet['motif'], 0, 255),
                'error_message' => $rejet['motif'] . ' (ligne ' . $rejet['ligne'] . ' de ' . $rejet['fichier'] . ')',
                'fichier' => mb_substr($rejet['fichier'], 0, 255),
                'ligne_source' => (int) $rejet['ligne'],
                'import_token' => $token,
                'donnees' => json_encode($donnees, \JSON_INVALID_UTF8_SUBSTITUTE),
                'created_at' => $now,
                'is_resolved' => 0,
            ];
            if (\count($lot) === self::BATCH) {
                $this->insererErreurs($lot);
                $total += \count($lot);
                $lot = [];
            }
        }
        if ($lot !== []) {
            $this->insererErreurs($lot);
            $total += \count($lot);
        }

        return $total;
    }

    /**
     * Indique si les rejets de l'import ont déjà été enregistrés pour correction.
     */
    public function rejetsEnregistres(string $token): bool
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM radiogrammes_errors WHERE import_token = ?', [$token]) > 0;
    }

    /**
     * Insère des lignes corrigées manuellement (page Erreurs) et met le registre des boîtes à jour.
     *
     * @param list<array<string, mixed>> $rows lignes produites par RadiogrammeNormalizer::toRow()
     */
    public function insererLignes(array $rows): void
    {
        $this->connection->transactional(function () use ($rows): void {
            foreach (array_chunk($rows, self::BATCH) as $lot) {
                $this->ecrire($lot);
            }
        });
        $this->boites->synchroniser();
    }

    /**
     * @param array<string, mixed> $row ligne produite par RadiogrammeNormalizer::toRow()
     */
    public function insererLigne(array $row): void
    {
        $this->insererLignes([$row]);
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
        $sql = 'SELECT * FROM radiogrammes';
        $conditions = [];
        $params = [];
        if ($site !== null && $site !== '') {
            $conditions[] = 'site = ?';
            $params[] = $site;
        } elseif ($sites !== null) {
            if ($sites === []) {
                $conditions[] = '0';
            } else {
                $conditions[] = 'site IN (' . implode(',', array_fill(0, \count($sites), '?')) . ')';
                array_push($params, ...$sites);
            }
        }
        if ($tranche !== null) {
            $conditions[] = 'tranche = ?';
            $params[] = $tranche;
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY site, tranche, boite, repere';

        (new Filesystem())->mkdir($this->workDir);
        $path = $this->workDir . '/export-' . bin2hex(random_bytes(8)) . '.xlsx';
        $writer = new Writer();
        $writer->openToFile($path);
        $line = static fn (array $values): Row => new Row(array_map(
            static fn (mixed $v): Cell => Cell::fromValue($v, detectFormulas: false),
            $values
        ));

        $writer->getCurrentSheet()->setName('Radiogrammes');
        $writer->addRow($line(array_keys(self::EXPORT_COLUMNS)));
        $requete = $this->connection->executeQuery($sql, $params);
        while (($row = $requete->fetchAssociative()) !== false) {
            $writer->addRow($line(array_map(
                static fn (string $champ): mixed => match ($champ) {
                    'isIps' => (int) $row['is_ips'],
                    'isQs' => (int) $row['is_qs'],
                    'fichier' => '',
                    default => $row[$champ] ?? '',
                },
                array_values(self::EXPORT_COLUMNS)
            )));
        }
        $writer->close();

        return $path;
    }

    /**
     * @param list<array<string, mixed>> $batch
     */
    private function insererErreurs(array $batch): void
    {
        $colonnes = array_keys($batch[0]);
        $valeurs = '(' . implode(',', array_fill(0, \count($colonnes), '?')) . ')';
        $this->connection->executeStatement(
            sprintf(
                'INSERT INTO radiogrammes_errors (%s) VALUES %s',
                implode(',', $colonnes),
                implode(',', array_fill(0, \count($batch), $valeurs))
            ),
            array_merge(...array_map(array_values(...), $batch))
        );
    }

    /**
     * @return iterable<array<string, mixed>>
     */
    private function lignes(string $token, string $nom): iterable
    {
        $handle = fopen($this->workDir . '/' . $token . '/' . $nom . '.jsonl', 'r');
        while (($line = fgets($handle)) !== false) {
            yield json_decode($line, true, flags: \JSON_THROW_ON_ERROR);
        }
        fclose($handle);
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function ecrire(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }
        $champs = array_keys($rows[0]);
        $colonnes = array_map(static fn (string $c): string => strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $c)), $champs);
        $valeurs = '(' . implode(',', array_fill(0, \count($champs), '?')) . ')';

        $this->connection->executeStatement(
            sprintf(
                'INSERT INTO radiogrammes (%s) VALUES %s ON DUPLICATE KEY UPDATE %s',
                implode(',', $colonnes),
                implode(',', array_fill(0, \count($rows), $valeurs)),
                implode(',', array_map(static fn (string $c): string => "$c = VALUES($c)", $colonnes))
            ),
            array_merge(...array_map(array_values(...), $rows))
        );

        return \count($rows);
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
