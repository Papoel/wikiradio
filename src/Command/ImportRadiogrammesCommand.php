<?php

namespace App\Command;

use App\Services\ImportDataService;
use App\Services\Import\ConvertisseurExcelCsv;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Override;
use Throwable;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use FilesystemIterator;
use SplFileInfo;

#[AsCommand(
    name: 'app:import-radiogrammes',
    description: 'Importe les radiogrammes depuis les fichiers CSV/Excel du dossier datas/'
)]
class ImportRadiogrammesCommand extends Command
{
    private const DATA_FOLDER = 'datas';
    private const EXTENSIONS = 'csv,xls,xlsx';

    public function __construct(
        private readonly ImportDataService $importDataService,
        private readonly ConvertisseurExcelCsv $convertisseur
    ) {
        parent::__construct();
    }

    #[Override]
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

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle($input, $output);
        $argument = $input->getArgument('file');
        $file = is_string($argument) ? $argument : null;

        $site = trim(is_scalar($valeur = $input->getOption('site')) ? (string) $valeur : '');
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

        [$csvFilenames, $tmpFiles] = $this->preparerFichiers($filenames, $style);

        try {
            $this->importDataService->importData(
                folder: self::DATA_FOLDER,
                filenames: $csvFilenames,
                style: $style,
                site: $site
            );
        } finally {
            foreach ($tmpFiles as $tmp) {
                if (is_file($tmp)) {
                    unlink($tmp);
                }
            }
        }

        return Command::SUCCESS;
    }

    /**
     * Les .xls/.xlsx sont convertis en CSV temporaires pour passer par le pipeline unique.
     *
     * @param string[] $filenames
     *
     * @return array{0: list<string>, 1: list<string>} fichiers CSV à importer et fichiers temporaires à nettoyer
     */
    private function preparerFichiers(array $filenames, SymfonyStyle $style): array
    {
        $tmpFiles = [];
        $csvFilenames = [];
        foreach ($filenames as $filename) {
            $path = self::DATA_FOLDER . '/' . $filename;
            if (!is_file($path)) {
                $style->warning("Fichier introuvable : {$filename} — ignoré.");
                continue;
            }
            if (!preg_match('/\.xlsx?$/i', $filename)) {
                $csvFilenames[] = $filename;
                continue;
            }
            $tmpName = '.import-tmp-' . substr(md5($filename), 0, 10) . '.csv';
            try {
                $converted = $this->convertisseur->convertir($path, self::DATA_FOLDER . '/' . $tmpName);
            } catch (Throwable $e) {
                $style->error("Échec de conversion Excel {$filename} : " . $e->getMessage());
                continue;
            }
            $tmpFiles[] = self::DATA_FOLDER . '/' . $tmpName;
            $csvFilenames[] = $tmpName;
            $style->note("{$filename} → {$converted} lignes converties en CSV.");
        }

        return [$csvFilenames, $tmpFiles];
    }

    /**
     * @return string[] chemins relatifs à datas/ (fichiers triés, récursif)
     */
    private function listDataFiles(): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(self::DATA_FOLDER, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $entry) {
            assert($entry instanceof SplFileInfo);
            if ($entry->isFile() && preg_match('/\.(csv|xlsx?)$/i', $entry->getFilename())) {
                $files[] = ltrim(substr($entry->getPathname(), strlen(self::DATA_FOLDER)), '/');
            }
        }
        sort($files);

        return $files;
    }
}
