<?php

declare(strict_types=1);

namespace App\Services\Import;

use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Convertit la première feuille d'un fichier Excel en CSV.
 * La ligne d'en-tête est détectée (première ligne avec ≥3 cellules non vides).
 */
class ConvertisseurExcelCsv
{
    /**
     * @return int nombre de lignes écrites
     */
    public function convertir(string $xlsPath, string $csvPath): int
    {
        $reader = IOFactory::createReaderForFile($xlsPath);
        $reader->setReadDataOnly(true);
        $worksheet = $reader->load($xlsPath)->getActiveSheet();

        $out = fopen($csvPath, 'wb');
        if ($out === false) {
            throw new RuntimeException("Impossible de créer {$csvPath}");
        }

        $written = 0;
        $headerFound = false;
        foreach ($worksheet->toArray(null, true, true, false) as $row) {
            $nonEmpty = array_filter($row, static fn (mixed $valeur): bool => is_scalar($valeur) && trim((string) $valeur) !== '');
            if ($nonEmpty === []) {
                continue;
            }
            // Avant la ligne d'en-tête : ignorer les titres (lignes à <3 cellules)
            if (!$headerFound && count($nonEmpty) < 3) {
                continue;
            }
            $headerFound = true;
            $line = array_map(static fn ($valeur) => is_scalar($valeur) ? (string) $valeur : '', $row);
            if ($written === 0) {
                $line = $this->dedupliquerEntetes($line);
            }
            fputcsv($out, $line);
            ++$written;
        }
        fclose($out);

        return $written;
    }

    /**
     * league/csv exige des en-têtes uniques et non vides :
     * les cellules vides/dupliquées sont renommées col_N.
     *
     * @param string[] $headers
     * @return string[]
     */
    private function dedupliquerEntetes(array $headers): array
    {
        $seen = [];
        foreach ($headers as $i => $header) {
            $name = trim($header) !== '' ? trim($header) : "col_{$i}";
            while (isset($seen[$name])) {
                $name .= '_';
            }
            $seen[$name] = true;
            $headers[$i] = $name;
        }

        return $headers;
    }
}
