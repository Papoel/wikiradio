<?php

namespace App\Services\Import;

use App\Entity\Radiogramme;
use App\Entity\RadiogrammeError;
use App\Repository\RadiogrammeErrorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Exception;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

/**
 * Registre des erreurs d'import : accumule les lignes fautives pendant
 * l'import puis les persiste dans radiogrammes_errors par lots, sur un
 * EntityManager dédié qui tolère les fermetures.
 */
final class SuiviErreursImport
{
    private ?EntityManagerInterface $entityManager = null;
    /** @var list<array{record: array<string, mixed>, errorType: string, errorMessage: string}> */
    private array $records = [];
    /** @var array<string, int> */
    private array $types = [];

    public function __construct(
        private readonly ManagerRegistry $doctrine,
        private readonly RadiogrammeErrorRepository $repository,
        private readonly RadiogrammeNormalizer $normalizer,
    ) {
    }

    /** Vide le registre avant un nouvel import. */
    public function raz(): void
    {
        $this->records = [];
        $this->types = [];
    }

    /**
     * Classe et enregistre une erreur d'importation dans le registre.
     *
     * @param array<string, mixed> $record
     */
    public function noter(array $record, Exception $e, ProgressBar $progressBar, ?string $customErrorType = null): void
    {
        $errorType = $customErrorType ?? self::typeErreur($e->getMessage());
        $this->types[$errorType] = ($this->types[$errorType] ?? 0) + 1;

        $this->records[] = [
            'record' => $record,
            'errorType' => $errorType,
            'errorMessage' => $e->getMessage(),
        ];

        $progressBar->setMessage(sprintf(
            'Erreur: %s pour le radiogramme %s',
            $errorType,
            Champs::texte($record, 'tranche') ?? 'inconnu'
        ));
    }

    /** Persiste les erreurs accumulées dans la table RadiogrammeError. */
    public function persister(SymfonyStyle $style): void
    {
        if ($this->records === []) {
            return;
        }

        $style->section('Enregistrement des erreurs pour analyse ultérieure');
        $progressBar = $style->createProgressBar(count($this->records));
        $progressBar->setFormat("%current%/%max% [%bar%] %percent:3s%% | %message%");
        $progressBar->setMessage('Enregistrement des erreurs...');
        $progressBar->start();

        $this->entityManager = null;
        $dejaVus = [];
        $processedCount = 0;
        $lot = [];

        foreach ($this->records as $errorData) {
            $processedCount += $this->empiler($errorData, $dejaVus, $lot, $style, $progressBar);
            $progressBar->advance();
        }
        if ($lot !== []) {
            $this->insererLot($lot, $style, $progressBar);
        }

        $progressBar->finish();
        $style->newLine();

        $processedCount === 0
            ? $style->info('Aucune nouvelle erreur à enregistrer')
            : $style->success(sprintf('%d erreurs enregistrées pour analyse ultérieure', $processedCount));

        $this->resumer($style);
    }

    /** Résumé des types d'erreurs rencontrées. */
    private function resumer(SymfonyStyle $style): void
    {
        if ($this->types === []) {
            return;
        }

        $style->section('Résumé des erreurs');
        foreach ($this->types as $type => $count) {
            $style->text(sprintf('- %s: %d', $type, $count));
        }
        $style->note('Les erreurs ont été enregistrées dans la table radiogrammes_errors pour analyse ultérieure.');
    }

    /** Type d'erreur déduit du message d'exception. */
    private static function typeErreur(string $errorMessage): string
    {
        if (str_contains($errorMessage, 'Duplicate entry') && str_contains($errorMessage, 'UNIQ_')) {
            return 'Erreur de doublon';
        }
        if (str_contains($errorMessage, 'Integrity constraint violation')) {
            return 'Erreur de contrainte d\'intégrité';
        }
        if (str_contains($errorMessage, 'The EntityManager is closed')) {
            return 'Erreur d\'EntityManager fermé';
        }

        return 'Erreur inconnue';
    }

    /**
     * Empile une erreur pour insertion par lot. Retourne 1 si l'erreur est nouvelle.
     *
     * @param array{record: array<string, mixed>, errorType: string, errorMessage: string} $errorData
     * @param array<string, true> $dejaVus
     * @param list<RadiogrammeError> $lot
     */
    private function empiler(array $errorData, array &$dejaVus, array &$lot, SymfonyStyle $style, ProgressBar $progressBar): int
    {
        $uniqueValue = $this->normalizer->valeurUnique($errorData['record']);

        // Éviter les doublons dans la même session
        if (isset($dejaVus[$uniqueValue])) {
            return 0;
        }
        $dejaVus[$uniqueValue] = true;

        try {
            if ($this->repository->findOneBy(['uniqueValue' => $uniqueValue]) !== null) {
                $progressBar->setMessage(sprintf('Erreur déjà enregistrée pour %s', $uniqueValue));

                return 0;
            }
            $lot[] = $this->hydrater($errorData['record'], $errorData['errorType'], $errorData['errorMessage'], $uniqueValue);
            if (count($lot) >= 5) {
                $this->insererLot($lot, $style, $progressBar);
                $lot = [];
            }
            $progressBar->setMessage(sprintf('Enregistrement de l\'erreur %d/%d', count($lot), count($this->records)));

            return 1;
        } catch (Exception $e) {
            $progressBar->setMessage(sprintf('Erreur lors de l\'enregistrement: %s', $e->getMessage()));
            $this->entityManager = null;

            return 0;
        }
    }

    /** Insère un lot d'erreurs, puis libère la mémoire. */
    /** @param list<RadiogrammeError> $errors */
    private function insererLot(array $errors, SymfonyStyle $style, ?ProgressBar $progressBar = null): void
    {
        if ($errors === []) {
            return;
        }

        try {
            $manager = $this->manager();
            foreach ($errors as $error) {
                $manager->persist($error);
            }
            $manager->flush();
            $manager->clear();
            gc_collect_cycles();
        } catch (Exception $e) {
            $progressBar
                ? $progressBar->setMessage('Erreur lors de l\'insertion: ' . $e->getMessage())
                : $style->warning('Erreur lors de l\'insertion: ' . $e->getMessage());

            $this->doctrine->resetManager('default');
        }
    }

    /** EntityManager dédié aux erreurs, recréé quand il a été fermé. */
    private function manager(): EntityManagerInterface
    {
        if ($this->entityManager !== null && $this->ouvert($this->entityManager)) {
            return $this->entityManager;
        }

        $this->doctrine->resetManager('default');
        $manager = $this->doctrine->getManager();
        assert($manager instanceof EntityManagerInterface);

        return $this->entityManager = $manager;
    }

    private function ouvert(EntityManagerInterface $manager): bool
    {
        try {
            $manager->getRepository(Radiogramme::class);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Construit l'entité d'erreur depuis la ligne CSV d'origine.
     *
     * @param array<string, mixed> $record
     */
    private function hydrater(array $record, string $errorType, string $errorMessage, string $uniqueValue): RadiogrammeError
    {
        $erreur = new RadiogrammeError();
        $erreur->setSite(Champs::texte($record, 'site') ?? '');

        // tranche doit être un int non-null
        $erreur->setTranche(Champs::entier($record, 'tranche'));

        // systeme : string non-null de 3 caractères max
        $erreur->setSysteme(substr(Champs::texteOuDefaut($record, 'systeme', '???'), 0, 3));

        $erreur->setLigne(Champs::texte($record, 'ligne'));
        $erreur->setBigramme(Champs::texte($record, 'bigramme'));
        $erreur->setPp(Champs::texte($record, 'pp'));
        $erreur->setIso(Champs::texte($record, 'iso'));

        // repere ne peut pas être null
        $erreur->setRepere(Champs::texteOuDefaut($record, 'repere', 'Non spécifié'));

        $erreur->setVisite(Champs::texte($record, 'visite'));

        // traversee pourrait être non nullable
        $erreur->setTraversee(Champs::texteOuDefaut($record, 'traversee', 'N/A'));

        $erreur->setArmoire(Champs::texte($record, 'armoire'));
        $erreur->setEtagere(Champs::texte($record, 'etagere'));
        $erreur->setBoite(Champs::texte($record, 'boite'));
        $erreur->setOi(Champs::texte($record, 'oi'));

        $erreur->setDate(Champs::date($record));

        $erreur->setRf(Champs::texte($record, 'rf'));
        $erreur->setIsIps(filter_var($record['isIps'] ?? false, FILTER_VALIDATE_BOOLEAN));
        $erreur->setIsQs(filter_var($record['isQs'] ?? false, FILTER_VALIDATE_BOOLEAN));
        $erreur->setCpp(Champs::texte($record, 'cpp'));
        $erreur->setCsp(Champs::texte($record, 'csp'));
        $erreur->setCommande(Champs::texte($record, 'commande'));

        // titulaire ne peut pas être null
        $erreur->setTitulaire(Champs::texteOuDefaut($record, 'titulaire', 'Non spécifié'));

        $erreur->setObservation(Champs::texte($record, 'observation'));

        $erreur->setErrorType($errorType);
        $erreur->setErrorMessage($errorMessage);
        $erreur->setUniqueValue($uniqueValue);

        return $erreur;
    }
}
