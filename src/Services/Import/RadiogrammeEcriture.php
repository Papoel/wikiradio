<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Services\BoiteSynchronizer;
use Doctrine\DBAL\Connection;
use InvalidArgumentException;
use RuntimeException;

/**
 * Écritures SQL des radiogrammes et de leurs erreurs d'import :
 * insertions par lots, enregistrement des rejets pour correction.
 */
final class RadiogrammeEcriture
{
    private const BATCH = 500;

    /** Champ des lignes normalisées => colonne de la table radiogrammes (whitelist SQL). */
    private const INSERT_COLUMNS = [
        'site' => 'site', 'tranche' => 'tranche', 'systeme' => 'systeme', 'ligne' => 'ligne',
        'bigramme' => 'bigramme', 'pp' => 'pp', 'iso' => 'iso', 'repere' => 'repere',
        'visite' => 'visite', 'traversee' => 'traversee', 'armoire' => 'armoire',
        'etagere' => 'etagere', 'boite' => 'boite', 'oi' => 'oi', 'rf' => 'rf',
        'cpp' => 'cpp', 'csp' => 'csp', 'commande' => 'commande', 'titulaire' => 'titulaire',
        'observation' => 'observation', 'date' => 'date', 'isIps' => 'is_ips',
        'isQs' => 'is_qs', 'uniqueValue' => 'unique_value',
    ];

    public function __construct(
        private readonly Connection $connection,
        private readonly BoiteSynchronizer $boites,
    ) {
    }

    /**
     * Insère des lignes normalisées puis met le registre des boîtes à jour.
     *
     * @param iterable<array<string, mixed>> $rows lignes produites par RadiogrammeNormalizer::toRow()
     */
    public function insererLignes(iterable $rows): void
    {
        $this->connection->transactional(function () use ($rows): void {
            $lot = [];
            foreach ($rows as $row) {
                $lot[] = $row;
                if (\count($lot) >= self::BATCH) {
                    $this->ecrire($lot);
                    $lot = [];
                }
            }
            if ($lot !== []) {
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
     * Enregistre les rejets d'un import dans radiogrammes_errors.
     * Renvoie 0 quand ils y sont déjà.
     *
     * @param iterable<array<string, mixed>> $rejets lignes de rejets lues par l'importeur
     */
    public function enregistrerRejets(string $token, string $site, iterable $rejets): int
    {
        if ($this->rejetsEnregistres($token)) {
            return 0;
        }

        $rejets = is_array($rejets) ? array_values($rejets) : iterator_to_array($rejets, false);
        if ($rejets === []) {
            return 0;
        }

        $this->purgerRejetsObsoletes($site, $rejets);

        $now = date('Y-m-d H:i:s');
        $lot = [];
        $total = 0;
        foreach ($rejets as $rejet) {
            $lot[] = self::ligneErreur($rejet, $site, $token, $now);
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

    /** Indique si les rejets de l'import ont déjà été enregistrés pour correction. */
    public function rejetsEnregistres(string $token): bool
    {
        $nombre = $this->connection->fetchOne('SELECT COUNT(*) FROM radiogrammes_errors WHERE import_token = ?', [$token]);

        return is_numeric($nombre) && (int) $nombre > 0;
    }

    /**
     * Insère ou met à jour des lignes dans radiogrammes.
     *
     * @param list<array<string, mixed>> $rows
     */
    public function ecrire(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }
        $colonnes = [];
        foreach (array_keys($rows[0]) as $champ) {
            $colonnes[] = self::INSERT_COLUMNS[$champ]
                ?? throw new InvalidArgumentException("Colonne de radiogramme inconnue : {$champ}");
        }
        $valeurs = '(' . implode(',', array_fill(0, \count($colonnes), '?')) . ')';

        $this->connection->executeStatement(
            sprintf(
                'INSERT INTO radiogrammes (%s) VALUES %s ON DUPLICATE KEY UPDATE %s',
                implode(',', $colonnes),
                implode(',', array_fill(0, \count($rows), $valeurs)),
                implode(',', array_map(static fn (string $colonne): string => "$colonne = VALUES($colonne)", $colonnes))
            ),
            array_merge(...array_map(array_values(...), $rows))
        );

        return \count($rows);
    }

    /** Supprime les anciennes entrées non résolues pour les mêmes lignes source. */
    /** @param list<array<string, mixed>> $rejets */
    private function purgerRejetsObsoletes(string $site, array $rejets): void
    {
        $parFichier = [];
        foreach ($rejets as $rejet) {
            $fichierNom = is_scalar($rejet['fichier'] ?? null) ? (string) $rejet['fichier'] : '';
            $parFichier[$fichierNom][] = is_numeric($rejet['ligne'] ?? null) ? (int) $rejet['ligne'] : 0;
        }
        foreach ($parFichier as $fichier => $numeros) {
            $this->connection->executeStatement(
                'DELETE FROM radiogrammes_errors WHERE is_resolved = 0 AND site = ? AND fichier = ? AND ligne_source IN (' . implode(',', array_fill(0, \count($numeros), '?')) . ')',
                [$site, $fichier, ...$numeros]
            );
        }
    }

    /**
     * Ligne SQL d'une erreur d'import pour radiogrammes_errors.
     *
     * @param array<string, mixed> $rejet
     *
     * @return array<string, string|int|null>
     */
    private static function ligneErreur(array $rejet, string $site, string $token, string $now): array
    {
        /** @var array<string, mixed> $donnees */
        $donnees = is_array($rejet['donnees'] ?? null) ? $rejet['donnees'] : [];
        $motif = self::texte($rejet['motif'] ?? null);
        $fichier = self::texte($rejet['fichier'] ?? null);
        $numero = self::entier($rejet['ligne'] ?? null);

        return [
            'site' => $site,
            'tranche' => self::entier($donnees['tranche'] ?? null),
            'systeme' => mb_substr(self::texte($donnees['systeme'] ?? null), 0, 12),
            'repere' => mb_substr(self::texte($donnees['repere'] ?? null), 0, 64),
            'traversee' => self::texteOuNull($donnees['traversee'] ?? null, 20),
            'boite' => self::texteOuNull($donnees['boite'] ?? null, 20),
            'titulaire' => mb_substr(self::texte($donnees['titulaire'] ?? null), 0, 255),
            'is_ips' => (int) filter_var($donnees['isIps'] ?? false, \FILTER_VALIDATE_BOOLEAN),
            'is_qs' => (int) filter_var($donnees['isQs'] ?? false, \FILTER_VALIDATE_BOOLEAN),
            'error_type' => mb_substr($motif, 0, 255),
            'error_message' => $motif . ' (ligne ' . $numero . ' de ' . $fichier . ')',
            'fichier' => mb_substr($fichier, 0, 255),
            'ligne_source' => $numero,
            'import_token' => $token,
            'donnees' => json_encode($donnees, \JSON_INVALID_UTF8_SUBSTITUTE) ?: '',
            'created_at' => $now,
            'is_resolved' => 0,
        ];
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

    /** Valeur scalaire du JSONL, normalisée en chaîne. */
    private static function texte(mixed $valeur): string
    {
        return is_scalar($valeur) ? (string) $valeur : '';
    }

    /** Valeur scalaire tronquée, ou null quand vide. */
    private static function texteOuNull(mixed $valeur, int $taille): ?string
    {
        $texte = self::texte($valeur);

        return $texte === '' ? null : mb_substr($texte, 0, $taille);
    }

    /** Valeur scalaire normalisée en entier. */
    private static function entier(mixed $valeur): int
    {
        return is_numeric($valeur) ? (int) $valeur : 0;
    }
}
