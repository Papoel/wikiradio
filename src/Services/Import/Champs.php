<?php

namespace App\Services\Import;

use DateTime;
use Exception;

/**
 * Lecture des champs d'une ligne CSV : les valeurs sont des mixed,
 * ces accesseurs les normalisent en types stricts.
 */
final class Champs
{
    /**
     * Valeur scalaire d'une ligne CSV, normalisée en chaîne ou null.
     *
     * @param array<string, mixed> $record
     */
    public static function texte(array $record, string $cle): ?string
    {
        $valeur = $record[$cle] ?? null;

        return is_scalar($valeur) ? trim((string) $valeur) : null;
    }

    /** @param array<string, mixed> $record */
    public static function texteOuDefaut(array $record, string $cle, string $defaut): string
    {
        return self::texte($record, $cle) ?: $defaut;
    }

    /** @param array<string, mixed> $record */
    public static function entier(array $record, string $cle): int
    {
        $valeur = self::texte($record, $cle);

        return $valeur !== null && is_numeric($valeur) ? (int) $valeur : 0;
    }

    /** @param array<string, mixed> $record */
    public static function date(array $record): ?DateTime
    {
        $dateString = self::texte($record, 'date');
        if ($dateString === null || $dateString === '') {
            return null;
        }
        try {
            return new DateTime($dateString);
        } catch (Exception) {
            // Si la conversion échoue, on laisse la date à null
            return null;
        }
    }
}
