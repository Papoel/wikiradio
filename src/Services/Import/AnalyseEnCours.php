<?php

declare(strict_types=1);

namespace App\Services\Import;

use Doctrine\DBAL\Connection;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * État mutable d'une analyse d'import en cours : flux de travail du dossier
 * temporaire, compteurs par fichier et cumulés, rapport à enregistrer.
 *
 * @psalm-type FichierRapport = array{nom: string, lignes: int, valides: int, rejetees: int, doublons: int, manquantes: list<string>, ignorees: list<string>, erreur: ?string}
 */
final class AnalyseEnCours
{
    /** @var resource */
    private $lignes;

    /** @var resource */
    private $rejets;

    /** @var array<string, true> */
    private array $vues = [];

    /** @var array<string, true> */
    private array $boitesNouvelles = [];

    /** @var array<string, int> */
    private array $existantes;

    /** @var array<string, int> */
    private array $boitesExistantes;

    /** @var array{site: string, import: null, fichiers: list<FichierRapport>, motifs: array<string, int>, exemples: list<array<string, mixed>>} */
    private array $rapport;

    /** @var array{lignes: int, nouvelles: int, existantes: int, rejetees: int, doublons: int} */
    private array $totaux = ['lignes' => 0, 'nouvelles' => 0, 'existantes' => 0, 'rejetees' => 0, 'doublons' => 0];

    public function __construct(string $dir, string $site, Connection $connection)
    {
        $this->lignes = fopen($dir . '/lignes.jsonl', 'w') ?: throw new RuntimeException('Impossible de créer le fichier de travail.');
        $this->rejets = fopen($dir . '/rejets.jsonl', 'w') ?: throw new RuntimeException('Impossible de créer le fichier de rejets.');
        $this->existantes = array_flip(array_map(
            static fn (mixed $valeur): string => is_scalar($valeur) ? (string) $valeur : '',
            $connection->fetchFirstColumn('SELECT unique_value FROM radiogrammes WHERE site = ?', [$site])
        ));
        $this->boitesExistantes = array_flip(array_map(
            static fn (mixed $valeur): string => is_scalar($valeur) ? mb_strtoupper((string) $valeur) : '',
            $connection->fetchFirstColumn('SELECT numero FROM boites WHERE site = ?', [$site])
        ));
        $this->rapport = ['site' => $site, 'import' => null, 'fichiers' => [], 'motifs' => [], 'exemples' => []];
    }

    /** Lit un fichier source et consomme ses lignes. */
    public function fichier(string $path, string $name, SpreadsheetReader $reader, RadiogrammeNormalizer $normalizer): void
    {
        /** @var FichierRapport $fichier */
        $fichier = ['nom' => $name, 'lignes' => 0, 'valides' => 0, 'rejetees' => 0, 'doublons' => 0, 'manquantes' => [], 'ignorees' => [], 'erreur' => null];
        $contenu = ['headers' => [], 'lines' => []];
        $map = [];
        try {
            $contenu = $reader->read($path);
            $map = $normalizer->columnMap($contenu['headers']);
            if ($contenu['headers'] === []) {
                $fichier['erreur'] = 'Aucune ligne d\'en-tête trouvée';
            }
            if ($fichier['erreur'] === null) {
                $fichier['manquantes'] = array_values(array_diff_key(RadiogrammeNormalizer::REQUIRED, array_flip($map)));
                $fichier['ignorees'] = array_values(array_filter(
                    array_diff($contenu['headers'], array_keys($map)),
                    static fn (string $entete): bool => !str_starts_with($entete, "col_") && !str_starts_with($entete, "?")
                ));
            }
        } catch (Throwable $e) {
            $fichier['erreur'] = 'Fichier illisible : ' . $e->getMessage();
        }
        if ($fichier['erreur'] !== null || $fichier['manquantes'] !== []) {
            $this->rapport['fichiers'][] = $fichier;

            return;
        }

        $site = $this->rapport['site'];
        foreach ($contenu['lines'] as [$numero, $valeurs]) {
            ++$fichier['lignes'];
            $this->ligne($fichier, $valeurs, $map, $name, $numero, $site, $normalizer);
        }
        foreach (['lignes', 'rejetees', 'doublons'] as $cle) {
            $this->totaux[$cle] += $fichier[$cle];
        }
        $this->rapport['fichiers'][] = $fichier;
    }

    /**
     * Ferme les flux et renvoie le rapport complet.
     *
     * @return array{site: string, import: null, fichiers: list<FichierRapport>, motifs: array<string, int>, exemples: list<array<string, mixed>>, totaux: array<string, int>}
     */
    public function clore(): array
    {
        fclose($this->lignes);
        fclose($this->rejets);

        arsort($this->rapport['motifs']);
        $this->rapport['totaux'] = $this->totaux + ['boites_nouvelles' => \count($this->boitesNouvelles)];

        return $this->rapport;
    }

    public function nombreRejets(): int
    {
        return $this->totaux['rejetees'];
    }

    /**
     * @param FichierRapport $fichier
     * @param array<string, string> $valeurs
     * @param array<string, string> $map
     */
    private function ligne(array &$fichier, array $valeurs, array $map, string $name, int $numero, string $site, RadiogrammeNormalizer $normalizer): void
    {
        $record = [];
        foreach ($map as $header => $champ) {
            $record[$champ] = $valeurs[$header];
        }
        try {
            $row = $normalizer->toRow($record, $site);
        } catch (InvalidArgumentException $e) {
            ++$fichier['rejetees'];
            $this->consignerRejet($name, $numero, $e->getMessage(), $record);

            return;
        }

        $uniqueValue = is_scalar($row['uniqueValue'] ?? null) ? (string) $row['uniqueValue'] : '';
        if (isset($this->vues[$uniqueValue])) {
            ++$fichier['doublons'];

            return;
        }
        $this->vues[$uniqueValue] = true;
        ++$fichier['valides'];
        isset($this->existantes[$uniqueValue]) ? ++$this->totaux['existantes'] : ++$this->totaux['nouvelles'];
        $boite = mb_strtoupper((string) $row['boite']);
        if ($boite !== '' && !isset($this->boitesExistantes[$boite])) {
            $this->boitesNouvelles[$boite] = true;
        }
        fwrite($this->lignes, json_encode($row + ['fichier' => $name], \JSON_INVALID_UTF8_SUBSTITUTE | \JSON_THROW_ON_ERROR) . "\n");
    }

    /** @param array<string, mixed> $record */
    private function consignerRejet(string $name, int $numero, string $motif, array $record): void
    {
        $this->rapport['motifs'][$motif] = ($this->rapport['motifs'][$motif] ?? 0) + 1;
        $rejet = [
            'fichier' => $name,
            'ligne' => $numero,
            'motif' => $motif,
            'contenu' => implode(' | ', array_filter(array_map(
                static fn (mixed $valeur): string => is_scalar($valeur) ? trim((string) $valeur) : '',
                $record
            ))),
            'donnees' => $record,
        ];
        if (\count($this->rapport['exemples']) < 15) {
            $this->rapport['exemples'][] = $rejet;
        }
        fwrite($this->rejets, json_encode($rejet, \JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
    }
}
