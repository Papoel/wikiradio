<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Entity\Radiogramme;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use DateTime;
use Normalizer;
use Exception;

/**
 * Règles de lecture des fichiers sources, communes à la commande d'import et à l'import web.
 */
class RadiogrammeNormalizer
{
    private const MOIS = [
        'jan' => 1, 'janv' => 1, 'janvier' => 1,
        'fev' => 2, 'fevr' => 2, 'feb' => 2, 'fevrier' => 2,
        'mar' => 3, 'mars' => 3,
        'avr' => 4, 'avri' => 4, 'avril' => 4,
        'mai' => 5,
        'jun' => 6, 'juin' => 6,
        'jul' => 7, 'juil' => 7, 'juillet' => 7,
        'aou' => 8, 'aout' => 8,
        'sep' => 9, 'sept' => 9, 'septembre' => 9,
        'oct' => 10, 'octo' => 10, 'octobre' => 10,
        'nov' => 11, 'nove' => 11, 'novembre' => 11,
        'dec' => 12, 'dece' => 12, 'decembre' => 12,
    ];

    /**
     * Correspondance entre les en-têtes de colonnes des fichiers sources
     * (hétérogènes selon les sites et les travées) et les clés canoniques
     * attendues par le service. La clé est l'en-tête normalisé : minuscules,
     * sans accents ni espaces.
     */
    private const COLUMN_ALIASES = [
        'tranche' => 'tranche',
        'tr' => 'tranche',
        'systeme' => 'systeme',
        'system' => 'systeme',
        'se' => 'systeme',
        'ligne' => 'ligne',
        'bigramme' => 'bigramme',
        'pp' => 'pp',
        'iso' => 'iso',
        'repere' => 'repere',
        'soudure' => 'repere',
        'visite' => 'visite',
        'traversee' => 'traversee',
        'travee' => 'traversee',
        'trav' => 'traversee',
        'armoire' => 'armoire',
        'arm' => 'armoire',
        'etagere' => 'etagere',
        'etag' => 'etagere',
        'boite' => 'boite',
        'oi' => 'oi',
        'date' => 'date',
        'rf' => 'rf',
        'ips' => 'isIps',
        'qs' => 'isQs',
        'cpp' => 'cpp',
        'csp' => 'csp',
        'commande' => 'commande',
        'cmd' => 'commande',
        'titulaire' => 'titulaire',
        'societe' => 'titulaire',
        'observation' => 'observation',
        'observations' => 'observation',
        'commentaire' => 'observation',
        'commentaires' => 'observation',
    ];

    /** Colonnes sans lesquelles un fichier ne peut pas être importé. */
    public const REQUIRED = ['tranche' => 'Tranche', 'repere' => 'Repère / Soudure', 'boite' => 'Boîte'];

    /** Champs texte de la table. */
    private const TEXT_FIELDS = [
        'systeme', 'ligne', 'bigramme', 'pp', 'iso', 'repere', 'visite', 'traversee',
        'armoire', 'etagere', 'boite', 'oi', 'rf', 'cpp', 'csp', 'commande',
        'titulaire', 'observation',
    ];

    /** @var array<string, int>|null */
    private ?array $lengths = null;

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param string[] $headers
     *
     * @return array<string, string> en-tête du fichier => clé canonique
     */
    public function columnMap(array $headers): array
    {
        $map = [];
        foreach ($headers as $header) {
            $canonical = self::COLUMN_ALIASES[$this->normalizeHeader($header)] ?? null;
            if ($canonical !== null) {
                $map[$header] = $canonical;
            }
        }

        return $map;
    }

    /**
     * Construit la ligne à enregistrer à partir d'un enregistrement aux clés canoniques.
     *
     * @param array<string, mixed> $record
     *
     * @return array<string, string|int|null> champs de l'entité, date au format Y-m-d
     *
     * @throws InvalidArgumentException si la ligne n'est pas compatible avec le modèle
     */
    public function toRow(array $record, string $site): array
    {
        $record = array_map(static fn (mixed $valeur): string => is_scalar($valeur) ? trim((string) $valeur) : '', $record);

        $tranche = $record['tranche'] ?? '';
        if (!is_numeric($tranche)) {
            throw new InvalidArgumentException($tranche === '' ? 'Tranche vide' : 'Tranche non numérique');
        }

        $date = null;
        if (($record['date'] ?? '') !== '') {
            [$date, $erreur] = $this->parseDate($record['date']);
            if ($erreur) {
                throw new InvalidArgumentException('Date non reconnue');
            }
        }

        $row = ['site' => $site, 'tranche' => (int) $tranche];
        foreach (self::TEXT_FIELDS as $field) {
            $value = $record[$field] ?? '';
            if (mb_strlen($value) > ($this->lengths()[$field] ?? \PHP_INT_MAX)) {
                throw new InvalidArgumentException("Valeur trop longue dans la colonne « {$field} »");
            }
            $row[$field] = $value === '' ? null : $value;
        }
        // Colonnes obligatoires en base.
        $row['systeme'] ??= '';
        $row['repere'] ??= '';
        $row['traversee'] ??= '';
        $row['titulaire'] ??= 'Non spécifié';
        $row['date'] = $date?->format('Y-m-d');
        $row['isIps'] = (int) filter_var($record['isIps'] ?? false, \FILTER_VALIDATE_BOOLEAN);
        $row['isQs'] = (int) filter_var($record['isQs'] ?? false, \FILTER_VALIDATE_BOOLEAN);
        // Même formule que Radiogramme::calculateUniqueValue().
        $row['uniqueValue'] = mb_strtoupper(implode('-', [
            $row['site'], $row['tranche'], $row['systeme'], $row['ligne'] ?? '', $row['bigramme'] ?? '',
            $row['iso'] ?? '', $row['repere'], $row['visite'] ?? '', $date?->format('Y'),
        ]));
        if (mb_strlen($row['uniqueValue']) > 255) {
            throw new InvalidArgumentException('Identifiant de la soudure trop long');
        }

        return $row;
    }

    /**
     * Convertit une valeur de date hétérogène (déc.-21, févr.-22, mars-23,
     * fev-23, 82, 1987, d/m/Y...) en DateTime.
     *
     * @return array{0: ?DateTime, 1: bool} [date convertie, erreur de format]
     */
    public function parseDate(string $dateString): array
    {
        $normalized = self::normaliserDate($dateString);

        return self::dateMoisAnnee($normalized)
            ?? self::dateNumerique($dateString)
            ?? self::dateFormatConnu($dateString)
            ?? self::dateLibre($dateString);
    }

    /**
     * Valeur unique d'un radiogramme à partir d'une ligne CSV.
     * La logique doit correspondre exactement à celle de l'entité
     * Radiogramme::getUniqueValue().
     *
     * @param array<string, mixed> $record
     */
    public function valeurUnique(array $record): string
    {
        $year = '';
        $dateString = Champs::texte($record, 'date');
        if ($dateString !== null && $dateString !== '') {
            [$date] = $this->parseDate($dateString);
            if ($date !== null) {
                $year = $date->format('Y');
            }
        }

        // Majuscules : la collation MySQL est insensible à la casse, la déduplication PHP doit l'être aussi
        return mb_strtoupper((Champs::texte($record, 'site') ?? '') . '-' .
               (Champs::texte($record, 'tranche') ?? '') . '-' .
               (Champs::texte($record, 'systeme') ?? '') . '-' .
               (Champs::texte($record, 'ligne') ?? '') . '-' .
               (Champs::texte($record, 'bigramme') ?? '') . '-' .
               (Champs::texte($record, 'iso') ?? '') . '-' .
               (Champs::texte($record, 'repere') ?? '') . '-' .
               (Champs::texte($record, 'visite') ?? '') . '-' .
               $year);
    }

    /** Minuscules, sans accents ni apostrophes. */
    private static function normaliserDate(string $dateString): string
    {
        $normalized = mb_strtolower(trim($dateString));
        $nfd = Normalizer::normalize($normalized, Normalizer::FORM_D);
        if ($nfd !== false) {
            $normalized = (string) preg_replace('/\p{Mn}+/u', '', is_string($nfd) ? $nfd : '');
        }

        return str_replace(["'", '’', '‘'], '', $normalized);
    }

    /**
     * Format "mois[-. /]année" : déc.-21, févr.-22, mars-23, fev-23, janv 2019...
     *
     * @return array{0: ?DateTime, 1: bool}|null null quand le format ne correspond pas
     */
    private static function dateMoisAnnee(string $normalized): ?array
    {
        if (!preg_match('/^([a-z]+)\.?[\s\-\/]+\.?(\d{2,4})$/', $normalized, $matches)) {
            return null;
        }
        $mois = self::MOIS[$matches[1]] ?? null;
        if ($mois === null) {
            return [null, true];
        }
        $annee = (int) $matches[2];
        if ($annee < 100) {
            // Règle métier : les films vont des années 80 à aujourd'hui
            $annee += $annee > 50 ? 1900 : 2000;
        }

        return [(new DateTime('today'))->setDate($annee, $mois, 1), false];
    }

    /**
     * Année sur 2 chiffres (82), numéro de série Excel (45658, base 1899-12-30) ou année sur 4 chiffres.
     *
     * @return array{0: ?DateTime, 1: bool}|null
     */
    private static function dateNumerique(string $dateString): ?array
    {
        if (!is_numeric($dateString)) {
            return null;
        }
        if (\strlen($dateString) === 2) {
            return [new DateTime((1900 + (int) $dateString) . '-01-01'), false];
        }
        if ((int) $dateString >= 29000 && (int) $dateString <= 80000) {
            return [(new DateTime('1899-12-30'))->modify('+' . (int) $dateString . ' days'), false];
        }
        if (\strlen($dateString) === 4) {
            return [new DateTime($dateString . '-01-01'), false];
        }

        return null;
    }

    /** @return array{0: ?DateTime, 1: bool}|null */
    private static function dateFormatConnu(string $dateString): ?array
    {
        foreach (['d/m/Y', 'Y-m-d', 'd-m-Y', 'Y/m/d', 'j/n/Y', 'j-n-Y'] as $format) {
            $date = DateTime::createFromFormat($format, $dateString);
            $errors = DateTime::getLastErrors();
            if ($date !== false && ($errors === false || $errors['warning_count'] + $errors['error_count'] === 0)) {
                return [$date, false];
            }
        }

        return null;
    }

    /** @return array{0: ?DateTime, 1: bool} */
    private static function dateLibre(string $dateString): array
    {
        try {
            return [new DateTime($dateString), false];
        } catch (Exception) {
            return [null, true];
        }
    }

    /**
     * Normalise un en-tête : minuscules, sans accents ni espaces superflus
     */
    private function normalizeHeader(string $header): string
    {
        $header = mb_strtolower(trim($header));
        $nfd = Normalizer::normalize($header, Normalizer::FORM_D);
        if ($nfd !== false) {
            $header = (string) preg_replace('/\p{Mn}+/u', '', is_string($nfd) ? $nfd : '');
        }

        // Ne garder que lettres et chiffres (ponctuation, espaces, apostrophes ignorés)
        return preg_replace('/[^a-z0-9]+/', '', $header) ?? $header;
    }

    /** @return array<string, int> */
    private function lengths(): array
    {
        if ($this->lengths === null) {
            $metadata = $this->entityManager->getClassMetadata(Radiogramme::class);
            $this->lengths = [];
            foreach (self::TEXT_FIELDS as $field) {
                $length = $metadata->getFieldMapping($field)->length;
                if ($length !== null) {
                    $this->lengths[$field] = $length;
                }
            }
        }

        return $this->lengths;
    }
}
