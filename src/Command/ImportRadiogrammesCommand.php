<?php

namespace App\Command;

use App\Services\ImportDataService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:import-radiogrammes',
    description: 'Importe les radiogrammes depuis les fichiers CSV/Excel du dossier datas/'
)]
class ImportRadiogrammesCommand extends Command
{
    private const DATA_FOLDER = 'datas';
    private const EXTENSIONS = 'csv,xls,xlsx';

    public function __construct(
        private readonly ImportDataService $importDataService
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(
                'file',
                InputArgument::OPTIONAL,
                'Chemin du fichier dans ' . self::DATA_FOLDER . '/ (tous les fichiers par défaut)'
            )
            ->addOption(
                'site',
                's',
                InputOption::VALUE_REQUIRED,
                'Site nucléaire d\'origine des données (ex : PEN, GRA) — obligatoire car absent des fichiers'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle($input, $output);
        $file = $input->getArgument('file');

        $site = trim((string) $input->getOption('site'));
        if ($site === '') {
            $style->error(
                'L\'option --site est obligatoire. Le site n\'étant présent dans aucun fichier, '
                . 'il doit être fourni à l\'import (ex : --site=PEN).'
            );
            return Command::FAILURE;
        }

        $filenames = $file !== null ? [$file] : $this->listDataFiles();

        if ($filenames === []) {
            $style->warning(sprintf('Aucun fichier %s trouvé dans le dossier %s/.', self::EXTENSIONS, self::DATA_FOLDER));
            return Command::SUCCESS;
        }

        // Les .xls/.xlsx sont convertis en CSV temporaires pour passer par le pipeline unique
        $tmpFiles = [];
        $csvFilenames = [];
        foreach ($filenames as $filename) {
            $path = self::DATA_FOLDER . '/' . $filename;
            if (!is_file($path)) {
                $style->warning("Fichier introuvable : {$filename} — ignoré.");
                continue;
            }
            if (preg_match('/\.xlsx?$/i', $filename)) {
                $tmpName = '.import-tmp-' . substr(md5($filename), 0, 10) . '.csv';
                try {
                    $converted = $this->convertXlsToCsv($path, self::DATA_FOLDER . '/' . $tmpName);
                } catch (\Throwable $e) {
                    $style->error("Échec de conversion Excel {$filename} : " . $e->getMessage());
                    continue;
                }
                $tmpFiles[] = self::DATA_FOLDER . '/' . $tmpName;
                $csvFilenames[] = $tmpName;
                $style->note("{$filename} → {$converted} lignes converties en CSV.");
            } else {
                $csvFilenames[] = $filename;
            }
        }

        try {
            $this->importDataService->importData(
                folder: self::DATA_FOLDER,
                filenames: $csvFilenames,
                style: $style,
                site: $site
            );
        } finally {
            foreach ($tmpFiles as $tmp) {
                @unlink($tmp);
            }
        }

        return Command::SUCCESS;
    }

    /**
     * @return string[] chemins relatifs à datas/ (fichiers triés, récursif)
     */
    private function listDataFiles(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(self::DATA_FOLDER, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $entry) {
            if ($entry->isFile() && preg_match('/\.(csv|xlsx?)$/i', $entry->getFilename())) {
                $files[] = ltrim(substr($entry->getPathname(), strlen(self::DATA_FOLDER)), '/');
            }
        }
        sort($files);

        return $files;
    }

    /**
     * Convertit la première feuille d'un fichier Excel en CSV.
     * La ligne d'en-tête est détectée (première ligne avec ≥3 cellules non vides).
     *
     * @return int nombre de lignes écrites
     */
    private function convertXlsToCsv(string $xlsPath, string $csvPath): int
    {
        $reader = IOFactory::createReaderForFile($xlsPath);
        $reader->setReadDataOnly(true);
        $worksheet = $reader->load($xlsPath)->getActiveSheet();

        $out = fopen($csvPath, 'wb');
        if ($out === false) {
            throw new \RuntimeException("Impossible de créer {$csvPath}");
        }

        $written = 0;
        $headerFound = false;
        foreach ($worksheet->toArray(null, true, true, false) as $row) {
            $nonEmpty = array_filter($row, static fn ($v): bool => $v !== null && trim((string) $v) !== '');
            if ($nonEmpty === []) {
                continue;
            }
            // Avant la ligne d'en-tête : ignorer les titres (lignes à <3 cellules)
            if (!$headerFound && count($nonEmpty) < 3) {
                continue;
            }
            $headerFound = true;
            $line = array_map(static fn ($v) => is_scalar($v) ? (string) $v : '', $row);
            if ($written === 0) {
                $line = $this->deduplicateHeaders($line);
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
    private function deduplicateHeaders(array $headers): array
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
