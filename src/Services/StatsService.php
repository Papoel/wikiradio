<?php

declare(strict_types=1);

namespace App\Services;

use App\Entity\Boite;
use App\Entity\Campagne;
use App\Entity\Observation;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Agrégats de la page Statistiques, calculés en SQL brut.
 * Le paramètre $sites porte le périmètre de l'utilisateur :
 * null = tous les sites (super admin), liste = ces sites uniquement.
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
     * @return list<array{site: string, radiogrammes: int, ips: int, qs: int, boites: int, sorties: int, emprunts: int, retards: int, campagnes_actives: int, erreurs: int, observations: int, observations_traitees: int}>
     */
    public function parSite(?array $sites): array
    {
        $rows = [];
        $ligne = static fn (string $site): array => [
            'site' => $site, 'radiogrammes' => 0, 'ips' => 0, 'qs' => 0,
            'boites' => 0, 'sorties' => 0, 'emprunts' => 0, 'retards' => 0,
            'campagnes_actives' => 0, 'erreurs' => 0, 'observations' => 0,
            'observations_traitees' => 0,
        ];

        [$where, $params, $types] = $this->filtre('site', $sites);
        foreach (
            $this->connection->executeQuery(
                "SELECT site, COUNT(*) AS n, COALESCE(SUM(is_ips), 0) AS ips, COALESCE(SUM(is_qs), 0) AS qs FROM radiogrammes {$where} GROUP BY site",
                $params,
                $types
            )->fetchAllAssociative() as $r
        ) {
            $rows[$r['site']] = $ligne((string) $r['site']);
            $rows[$r['site']]['radiogrammes'] = (int) $r['n'];
            $rows[$r['site']]['ips'] = (int) $r['ips'];
            $rows[$r['site']]['qs'] = (int) $r['qs'];
        }

        foreach (
            $this->connection->executeQuery(
                "SELECT site, statut, COUNT(*) AS n FROM boites {$where} GROUP BY site, statut",
                $params,
                $types
            )->fetchAllAssociative() as $r
        ) {
            $rows[$r['site']] ??= $ligne((string) $r['site']);
            $rows[$r['site']]['boites'] += (int) $r['n'];
            if ($r['statut'] === Boite::STATUT_SORTIE) {
                $rows[$r['site']]['sorties'] = (int) $r['n'];
            }
        }

        // Le site d'un emprunt est celui de sa boîte, ou de la campagne.
        [$whereEmprunts, $paramsEmprunts, $typesEmprunts] = $this->filtre('COALESCE(b.site, c.site)', $sites, 'AND');
        foreach (
            $this->connection->executeQuery(
                "SELECT COALESCE(b.site, c.site) AS site, COUNT(*) AS n,
                    SUM(e.date_retour_prevue < :jour) AS retards
             FROM emprunts e
             LEFT JOIN boites b ON e.boite_id = b.id
             LEFT JOIN campagnes c ON e.campagne_id = c.id
             WHERE e.date_retour_effective IS NULL {$whereEmprunts}
             GROUP BY site",
                ['jour' => (new \DateTimeImmutable('today'))->format('Y-m-d'), ...$paramsEmprunts],
                ['jour' => \Doctrine\DBAL\ParameterType::STRING, ...$typesEmprunts]
            )->fetchAllAssociative() as $r
        ) {
            if ($r['site'] === null) {
                continue;
            }
            $rows[$r['site']] ??= $ligne((string) $r['site']);
            $rows[$r['site']]['emprunts'] = (int) $r['n'];
            $rows[$r['site']]['retards'] = (int) $r['retards'];
        }

        foreach (
            $this->connection->executeQuery(
                "SELECT site, statut, COUNT(*) AS n FROM campagnes {$where} GROUP BY site, statut",
                $params,
                $types
            )->fetchAllAssociative() as $r
        ) {
            $rows[$r['site']] ??= $ligne((string) $r['site']);
            if ($r['statut'] !== Campagne::STATUT_TERMINEE) {
                $rows[$r['site']]['campagnes_actives'] += (int) $r['n'];
            }
        }

        [$whereErreurs, $paramsErreurs, $typesErreurs] = $this->filtre('site', $sites, 'AND');
        foreach (
            $this->connection->executeQuery(
                "SELECT site, COUNT(*) AS n FROM radiogrammes_errors WHERE is_resolved = 0 {$whereErreurs} GROUP BY site",
                $paramsErreurs,
                $typesErreurs
            )->fetchAllAssociative() as $r
        ) {
            $rows[$r['site']] ??= $ligne((string) $r['site']);
            $rows[$r['site']]['erreurs'] = (int) $r['n'];
        }

        [$whereObs, $paramsObs, $typesObs] = $this->filtre('b.site', $sites);
        foreach (
            $this->connection->executeQuery(
                "SELECT b.site, o.statut, COUNT(*) AS n FROM observations o JOIN boites b ON o.boite_id = b.id {$whereObs} GROUP BY b.site, o.statut",
                $paramsObs,
                $typesObs
            )->fetchAllAssociative() as $r
        ) {
            $rows[$r['site']] ??= $ligne((string) $r['site']);
            $clef = $r['statut'] === Observation::STATUT_TRAITEE ? 'observations_traitees' : 'observations';
            $rows[$r['site']][$clef] = (int) $r['n'];
        }

        ksort($rows);

        return array_values($rows);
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

        return array_map(
            static fn (array $r): array => ['tranche' => (int) $r['tranche'], 'radiogrammes' => (int) $r['n']],
            $this->connection->executeQuery(
                "SELECT tranche, COUNT(*) AS n FROM radiogrammes {$where} GROUP BY tranche ORDER BY tranche",
                $params,
                $types
            )->fetchAllAssociative()
        );
    }

    public function nombreUtilisateurs(): int
    {
        return (int) $this->connection->executeQuery('SELECT COUNT(*) FROM users')->fetchOne();
    }

    /**
     * Clause de restriction par site, paramétrée.
     *
     * @param list<string>|null $sites
     *
     * @return array{string, array<string, mixed>, array<string, int>}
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
