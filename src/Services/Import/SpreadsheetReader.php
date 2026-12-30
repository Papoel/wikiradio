<?php

declare(strict_types=1);

namespace App\Services\Import;

use PhpOffice\PhpSpreadsheet\IOFactory;
use SplFileObject;

/**
 * Lit un fichier CSV ou Excel. La première ligne d'au moins trois cellules est l'en-tête,
 * les lignes de titre qui la précèdent sont ignorées.
 */
class SpreadsheetReader
{
    /**
     * @return array{headers: list<string>, lines: list<array{int, array<string, string>}>} lignes : [numéro dans le fichier, valeurs]
     */
    public function read(string $path): array
    {
        $headers = null;
        $lines = [];
        foreach ($this->rows($path) as $number => $row) {
            $row = array_values(array_map(static fn (mixed $valeur): string => is_scalar($valeur) ? trim((string) $valeur) : '', $row));
            $filled = \count(array_filter($row, static fn (string $valeur): bool => $valeur !== ''));
            if ($filled === 0 || ($headers === null && $filled < 3)) {
                continue;
            }
            if ($headers === null) {
                $headers = $this->uniqueHeaders($row);
                continue;
            }
            $lines[] = [$number, array_combine($headers, \array_slice(array_pad($row, \count($headers), ''), 0, \count($headers)))];
        }

        return ['headers' => $headers ?? [], 'lines' => $lines];
    }

    /**
     * @return iterable<int, array<int, mixed>>
     */
    private function rows(string $path): iterable
    {
        if (preg_match('/\.csv$/i', $path)) {
            $file = new SplFileObject($path);
            $first = (string) $file->fgets();
            // Excel en français exporte avec des points-virgules.
            $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $file->rewind();
            $number = 0;
            while (!$file->eof()) {
                $row = $file->fgetcsv($delimiter, '"', '');
                if (\is_array($row)) {
                    if ($number === 0 && isset($row[0])) {
                        $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
                    }
                    yield ++$number => $row;
                }
            }

            return;
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);
        foreach ($spreadsheet->getActiveSheet()->toArray(null, true, true, false) as $index => $row) {
            yield $index + 1 => array_values($row);
        }
        $spreadsheet->disconnectWorksheets();
    }

    /**
     * @param list<string> $headers
     *
     * @return list<string> les cellules vides ou répétées sont renommées
     */
    private function uniqueHeaders(array $headers): array
    {
        $seen = [];
        foreach ($headers as $i => $header) {
            $name = $header !== '' ? $header : "col_{$i}";
            while (isset($seen[$name])) {
                $name .= '_';
            }
            $seen[$name] = true;
            $headers[$i] = $name;
        }

        return $headers;
    }
}
