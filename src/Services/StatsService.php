<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\Boite;
use App\Entity\Campagne;
use App\Entity\Observation;
use DateTimeImmutable;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

/**
 * Agrégats de la page Statistiques, calculés en SQL brut.
 * Le paramètre $sites porte le périmètre de l'utilisateur :
 * null = tous les sites (super admin), liste = ces sites uniquement.
 *
 * @psalm-type LigneSite = array{
 *     site: string, radiogrammes: int, ips: int, qs: int, boites: int, sorties: int,
 *     emprunts: int, retards: int, campagnes_actives: int, erreurs: int,
 *     observations: int, observations_traitees: int,
 * }
 */
class StatsService
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /**
     * Indicateurs par site, limités au périmètre donné.
     *
     * @param list<string>|null $sites
     *
     * @return list<LigneSite>
     */
    public function parSite(?array $sites): array
    {
        $lignes = [];
        $this->remplirRadiogrammes($lignes, $sites);
        $this->remplirBoites($lignes, $sites);
        $this->remplirEmprunts($lignes, $sites);
        $this->remplirCampagnes($lignes, $sites);
        $this->remplirErreurs($lignes, $sites);
        $this->remplirObservations($lignes, $sites);
        ksort($lignes);

        return array_values($lignes);
    }

    /**
     * Radiogrammes par tranche, limités au périmètre donné.
     *
     * @param list<string>|null $sites
     *
     * @return list<array{tranche: int, radiogrammes: int}>
     */
    public function parTranche(?array $sites): array
    {
        [$where, $params, $types] = $this->filtre('site', $sites);
        /** @var list<array{tranche: int|string, n: int|string}> $lignes */
        $lignes = $this->connection->executeQuery(
            "SELECT tranche, COUNT(*) AS n FROM radiogrammes {$where} GROUP BY tranche ORDER BY tranche",
            $params,
            $types
        )->fetchAllAssociative();

        return array_map(
            static fn (array $row): array => ['tranche' => (int) $row['tranche'], 'radiogrammes' => (int) $row['n']],
            $lignes
        );
    }

    public function nombreUtilisateurs(): int
    {
        $total = $this->connection->executeQuery('SELECT COUNT(*) FROM users')->fetchOne();

        return is_numeric($total) ? (int) $total : 0;
    }

    /** @return LigneSite */
    private function ligneVide(string $site): array
    {
        return [
            'site' => $site, 'radiogrammes' => 0, 'ips' => 0, 'qs' => 0,
            'boites' => 0, 'sorties' => 0, 'emprunts' => 0, 'retards' => 0,
            'campagnes_actives' => 0, 'erreurs' => 0, 'observations' => 0,
            'observations_traitees' => 0,
        ];
    }

    /**
     * @param array<string, LigneSite> $lignes
     * @param list<string>|null      $sites
     */
    private function remplirRadiogrammes(array &$lignes, ?array $sites): void
    {
        [$where, $params, $types] = $this->filtre('site', $sites);
        /** @var list<array{site: string, n: int|string, ips: int|string, qs: int|string}> $rows */
        $rows = $this->connection->executeQuery(
            "SELECT site, COUNT(*) AS n, COALESCE(SUM(is_ips), 0) AS ips, COALESCE(SUM(is_qs), 0) AS qs FROM radiogrammes {$where} GROUP BY site",
            $params,
            $types
        )->fetchAllAssociative();
        foreach ($rows as $r) {
            $lignes[$r['site']] = $this->ligneVide($r['site']);
            $lignes[$r['site']]['radiogrammes'] = (int) $r['n'];
            $lignes[$r['site']]['ips'] = (int) $r['ips'];
            $lignes[$r['site']]['qs'] = (int) $r['qs'];
        }
    }

    /**
     * @param array<string, LigneSite> $lignes
     * @param list<string>|null      $sites
     */
    private function remplirBoites(array &$lignes, ?array $sites): void
    {
        [$where, $params, $types] = $this->filtre('site', $sites);
        /** @var list<array{site: string, statut: string, n: int|string}> $rows */
        $rows = $this->connection->executeQuery(
            "SELECT site, statut, COUNT(*) AS n FROM boites {$where} GROUP BY site, statut",
            $params,
            $types
        )->fetchAllAssociative();
        foreach ($rows as $r) {
            $lignes[$r['site']] ??= $this->ligneVide($r['site']);
            $lignes[$r['site']]['boites'] += (int) $r['n'];
            if ($r['statut'] === Boite::STATUT_SORTIE) {
                $lignes[$r['site']]['sorties'] = (int) $r['n'];
            }
        }
    }

    /**
     * Le site d'un emprunt est celui de sa boîte, ou de la campagne.
     *
     * @param array<string, LigneSite> $lignes
     * @param list<string>|null      $sites
     */
    private function remplirEmprunts(array &$lignes, ?array $sites): void
    {
        [$where, $params, $types] = $this->filtre('COALESCE(b.site, c.site)', $sites, 'AND');
        /** @var list<array{site: ?string, n: int|string, retards: int|string|null}> $rows */
        $rows = $this->connection->executeQuery(
            "SELECT COALESCE(b.site, c.site) AS site, COUNT(*) AS n,
                    SUM(e.date_retour_prevue < :jour) AS retards
             FROM emprunts e
             LEFT JOIN boites b ON e.boite_id = b.id
             LEFT JOIN campagnes c ON e.campagne_id = c.id
             WHERE e.date_retour_effective IS NULL {$where}
             GROUP BY site",
            ['jour' => (new DateTimeImmutable('today'))->format('Y-m-d'), ...$params],
            ['jour' => ParameterType::STRING, ...$types]
        )->fetchAllAssociative();
        foreach ($rows as $r) {
            if ($r['site'] === null) {
                continue;
            }
            $lignes[$r['site']] ??= $this->ligneVide($r['site']);
            $lignes[$r['site']]['emprunts'] = (int) $r['n'];
            $lignes[$r['site']]['retards'] = (int) $r['retards'];
        }
    }

    /**
     * @param array<string, LigneSite> $lignes
     * @param list<string>|null      $sites
     */
    private function remplirCampagnes(array &$lignes, ?array $sites): void
    {
        [$where, $params, $types] = $this->filtre('site', $sites);
        /** @var list<array{site: string, statut: string, n: int|string}> $rows */
        $rows = $this->connection->executeQuery(
            "SELECT site, statut, COUNT(*) AS n FROM campagnes {$where} GROUP BY site, statut",
            $params,
            $types
        )->fetchAllAssociative();
        foreach ($rows as $r) {
            $lignes[$r['site']] ??= $this->ligneVide($r['site']);
            if ($r['statut'] !== Campagne::STATUT_TERMINEE) {
                $lignes[$r['site']]['campagnes_actives'] += (int) $r['n'];
            }
        }
    }

    /**
     * @param array<string, LigneSite> $lignes
     * @param list<string>|null      $sites
     */
    private function remplirErreurs(array &$lignes, ?array $sites): void
    {
        [$where, $params, $types] = $this->filtre('site', $sites, 'AND');
        /** @var list<array{site: string, n: int|string}> $rows */
        $rows = $this->connection->executeQuery(
            "SELECT site, COUNT(*) AS n FROM radiogrammes_errors WHERE is_resolved = 0 {$where} GROUP BY site",
            $params,
            $types
        )->fetchAllAssociative();
        foreach ($rows as $r) {
            $lignes[$r['site']] ??= $this->ligneVide($r['site']);
            $lignes[$r['site']]['erreurs'] = (int) $r['n'];
        }
    }

    /**
     * @param array<string, LigneSite> $lignes
     * @param list<string>|null      $sites
     */
    private function remplirObservations(array &$lignes, ?array $sites): void
    {
        [$where, $params, $types] = $this->filtre('b.site', $sites);
        /** @var list<array{site: string, statut: string, n: int|string}> $rows */
        $rows = $this->connection->executeQuery(
            "SELECT b.site, o.statut, COUNT(*) AS n FROM observations o JOIN boites b ON o.boite_id = b.id {$where} GROUP BY b.site, o.statut",
            $params,
            $types
        )->fetchAllAssociative();
        foreach ($rows as $r) {
            $lignes[$r['site']] ??= $this->ligneVide($r['site']);
            $clef = $r['statut'] === Observation::STATUT_TRAITEE ? 'observations_traitees' : 'observations';
            $lignes[$r['site']][$clef] = (int) $r['n'];
        }
    }

    /**
     * Clause de restriction par site, paramétrée.
     *
     * @param list<string>|null $sites
     *
     * @return array{string, array<string, mixed>, array<string, ArrayParameterType|ParameterType>}
     */
    private function filtre(string $colonne, ?array $sites, string $mot = 'WHERE'): array
    {
        if ($sites === null) {
            return ['', [], []];
        }
        if ($sites === []) {
            return [" {$mot} 1 = 0", [], []];
        }

        return [" {$mot} {$colonne} IN (:perimetre)", ['perimetre' => $sites], ['perimetre' => ArrayParameterType::STRING]];
    }
}
