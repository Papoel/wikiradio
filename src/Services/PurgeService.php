<?php

declare(strict_types=1);

namespace App\Services;

use Doctrine\DBAL\Connection;
use InvalidArgumentException;

/**
 * Purges de la base réservées au super administrateur.
 * Chaque action est une suite d'étapes SQL exécutées dans l'ordre des
 * dépendances entre tables : l'aperçu joue le SELECT COUNT de chaque
 * étape, l'exécution joue le DELETE/UPDATE, le tout en transaction.
 * Les données sont supprimées en SQL brut : les entités en mémoire
 * de l'EntityManager ne sont pas concernées (aucune n'est chargée ici).
 */
class PurgeService
{
    /** @var array<string, string> */
    public const array ACTIONS = [
        'site' => 'Purger tout un site',
        'radiogrammes' => 'Purger les radiogrammes et boîtes d\'un site',
        'campagnes' => 'Purger les campagnes d\'un site',
        'users' => 'Purger les utilisateurs (hors super administrateurs)',
        'mouvements' => 'Purger le journal des mouvements',
    ];

    /** Actions qui demandent le choix d'un site. */
    public const array ACTIONS_SITE = ['site', 'radiogrammes', 'campagnes'];

    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /**
     * Sites présents en base, pour alimenter les listes du formulaire.
     *
     * @return list<string>
     */
    public function sites(): array
    {
        return array_map(static fn (mixed $valeur): string => is_scalar($valeur) ? (string) $valeur : '', array_column($this->connection->executeQuery(
            'SELECT DISTINCT site FROM radiogrammes UNION SELECT site FROM boites UNION SELECT site FROM campagnes ORDER BY 1'
        )->fetchAllAssociative(), 'site'));
    }

    /**
     * Compte ce que l'action supprimerait ou modifierait.
     *
     * @return list<array{label: string, nombre: int}>
     */
    public function apercu(string $action, ?string $site): array
    {
        return $this->compter($action, $site, 'count');
    }

    /**
     * Exécute l'action en transaction et rend les lignes touchées.
     *
     * @return list<array{label: string, nombre: int}>
     */
    public function executer(string $action, ?string $site, int $adminId): array
    {
        return $this->connection->transactional(fn () => $this->compter($action, $site, 'sql', $adminId));
    }

    /**
     * @return list<array{label: string, nombre: int}>
     */
    private function compter(string $action, ?string $site, string $colonne, int $adminId = 0): array
    {
        $params = $site !== null ? ['site' => $site] : [];
        $resultat = [];
        foreach ($this->etapes($action, $adminId) as $etape) {
            $valeur = $colonne === 'count'
                ? $this->connection->fetchOne($etape['count'], $params)
                : $this->connection->executeStatement($etape['sql'], $params);
            $nombre = is_numeric($valeur) ? (int) $valeur : 0;
            $resultat[] = ['label' => $etape['label'], 'nombre' => $nombre];
        }

        return $resultat;
    }

    /**
     * @return list<array{label: string, count: string, sql: string}>
     */
    private function etapes(string $action, int $adminId): array
    {
        return match ($action) {
            'site' => $this->etapesSite(),
            'radiogrammes' => $this->etapesRadiogrammes(),
            'campagnes' => $this->etapesCampagnes(),
            'users' => $this->etapesUsers($adminId),
            'mouvements' => [$this->etape('Mouvements du journal', 'DELETE FROM mouvements')],
            default => throw new InvalidArgumentException("Action de purge inconnue : {$action}"),
        };
    }

    /**
     * @return list<array{label: string, count: string, sql: string}>
     */
    private function etapesSite(): array
    {
        $campagnes = 'SELECT id FROM campagnes WHERE site = :site';
        $lots = "SELECT l.id FROM lots l JOIN campagnes c ON c.id = l.campagne_id WHERE c.site = :site";
        $boites = 'SELECT id FROM boites WHERE site = :site';
        $radios = 'SELECT id FROM radiogrammes WHERE site = :site';
        $emprunts = "boite_id IN ({$boites}) OR campagne_id IN ({$campagnes}) OR lot_id IN ({$lots})";

        return [
            $this->etape(
                'Relances',
                "DELETE FROM relances WHERE lot_id IN ({$lots}) OR emprunt_id IN (SELECT id FROM emprunts WHERE {$emprunts})"
            ),
            $this->etape(
                'Emprunts',
                "DELETE FROM emprunts WHERE {$emprunts}"
            ),
            $this->etape(
                'Observations sur boîtes',
                "DELETE FROM observations WHERE boite_id IN ({$boites})"
            ),
            $this->etape(
                'Soudures rattachées aux campagnes',
                "DELETE FROM campagnes_soudures WHERE campagne_id IN ({$campagnes}) OR radiogramme_id IN ({$radios})"
            ),
            $this->etape(
                'Lots',
                "DELETE FROM lots WHERE campagne_id IN ({$campagnes})"
            ),
            $this->etape(
                'Campagnes',
                'DELETE FROM campagnes WHERE site = :site'
            ),
            $this->etape(
                'Boîtes',
                'DELETE FROM boites WHERE site = :site'
            ),
            $this->etape(
                "Lignes d'erreurs d'import",
                'DELETE FROM radiogrammes_errors WHERE site = :site'
            ),
            $this->etape(
                'Radiogrammes',
                'DELETE FROM radiogrammes WHERE site = :site'
            ),
        ];
    }

    /**
     * @return list<array{label: string, count: string, sql: string}>
     */
    private function etapesRadiogrammes(): array
    {
        $boites = 'SELECT id FROM boites WHERE site = :site';
        $radios = 'SELECT id FROM radiogrammes WHERE site = :site';

        return [
            $this->etape(
                'Relances',
                "DELETE FROM relances WHERE emprunt_id IN (SELECT id FROM emprunts WHERE boite_id IN ({$boites}))"
            ),
            $this->etape(
                'Emprunts',
                "DELETE FROM emprunts WHERE boite_id IN ({$boites})"
            ),
            $this->etape(
                'Observations sur boîtes',
                "DELETE FROM observations WHERE boite_id IN ({$boites})"
            ),
            $this->etape(
                'Soudures rattachées aux campagnes',
                "DELETE FROM campagnes_soudures WHERE radiogramme_id IN ({$radios})"
            ),
            $this->etape(
                'Boîtes',
                'DELETE FROM boites WHERE site = :site'
            ),
            $this->etape(
                "Lignes d'erreurs d'import",
                'DELETE FROM radiogrammes_errors WHERE site = :site'
            ),
            $this->etape(
                'Radiogrammes',
                'DELETE FROM radiogrammes WHERE site = :site'
            ),
        ];
    }

    /**
     * @return list<array{label: string, count: string, sql: string}>
     */
    private function etapesCampagnes(): array
    {
        $campagnes = 'SELECT id FROM campagnes WHERE site = :site';
        $lots = "SELECT l.id FROM lots l JOIN campagnes c ON c.id = l.campagne_id WHERE c.site = :site";
        $emprunts = "campagne_id IN ({$campagnes}) OR lot_id IN ({$lots})";

        return [
            $this->etape(
                'Relances',
                "DELETE FROM relances WHERE lot_id IN ({$lots}) OR emprunt_id IN (SELECT id FROM emprunts WHERE {$emprunts})"
            ),
            $this->etape(
                'Emprunts',
                "DELETE FROM emprunts WHERE {$emprunts}"
            ),
            $this->etape(
                'Soudures rattachées aux campagnes',
                "DELETE FROM campagnes_soudures WHERE campagne_id IN ({$campagnes})"
            ),
            $this->etape(
                'Lots',
                "DELETE FROM lots WHERE campagne_id IN ({$campagnes})"
            ),
            $this->etape(
                'Campagnes',
                'DELETE FROM campagnes WHERE site = :site'
            ),
            // Une boîte n'a plus de sortie en cours quand ses emprunts
            // de la campagne sont supprimés : elle repasse « disponible ».
            [
                'label' => 'Boîtes repassées disponibles',
                'count' => "SELECT COUNT(DISTINCT boite_id) FROM emprunts WHERE ({$emprunts}) AND date_retour_effective IS NULL",
                'sql' => "UPDATE boites SET statut = 'disponible' WHERE statut = 'sortie'
                          AND NOT EXISTS (SELECT 1 FROM emprunts e WHERE e.boite_id = boites.id AND e.date_retour_effective IS NULL)",
            ],
        ];
    }

    /**
     * @return list<array{label: string, count: string, sql: string}>
     */
    private function etapesUsers(int $adminId): array
    {
        // LIKE et non JSON_CONTAINS : cohérent avec UserRepository,
        // le rôle entre guillemets évite de matcher ROLE_SUPER_ADMIN
        // quand on cherche ROLE_ADMIN.
        $nonSuper = "SELECT id FROM users WHERE roles NOT LIKE '%\"ROLE_SUPER_ADMIN\"%'";

        return [
            [
                'label' => 'Campagnes réattribuées à votre compte',
                'count' => "SELECT COUNT(*) FROM campagnes WHERE created_by_id IN ({$nonSuper})",
                'sql' => "UPDATE campagnes SET created_by_id = {$adminId} WHERE created_by_id IN ({$nonSuper})",
            ],
            [
                'label' => 'Observations réattribuées à votre compte',
                'count' => "SELECT COUNT(*) FROM observations WHERE auteur_id IN ({$nonSuper})",
                'sql' => "UPDATE observations SET auteur_id = {$adminId} WHERE auteur_id IN ({$nonSuper})",
            ],
            [
                'label' => 'Traitements d\'observations anonymisés',
                'count' => "SELECT COUNT(*) FROM observations WHERE traitee_par_id IN ({$nonSuper})",
                'sql' => "UPDATE observations SET traitee_par_id = NULL WHERE traitee_par_id IN ({$nonSuper})",
            ],
            [
                'label' => 'Lots détachés de leur compte responsable',
                'count' => "SELECT COUNT(*) FROM lots WHERE responsable_id IN ({$nonSuper})",
                'sql' => "UPDATE lots SET responsable_id = NULL WHERE responsable_id IN ({$nonSuper})",
            ],
            [
                'label' => 'Déclarants effacés des emprunts',
                'count' => "SELECT COUNT(*) FROM emprunts WHERE created_by_id IN ({$nonSuper})",
                'sql' => "UPDATE emprunts SET created_by_id = NULL WHERE created_by_id IN ({$nonSuper})",
            ],
            [
                'label' => 'Journal des mouvements anonymisé',
                'count' => "SELECT COUNT(*) FROM mouvements WHERE user_id IN ({$nonSuper})",
                'sql' => "UPDATE mouvements SET user_id = NULL WHERE user_id IN ({$nonSuper})",
            ],
            $this->etape(
                'Comptes utilisateurs supprimés',
                'DELETE FROM users WHERE roles NOT LIKE \'%"ROLE_SUPER_ADMIN"%\''
            ),
        ];
    }

    /**
     * @return array{label: string, count: string, sql: string}
     */
    private function etape(string $label, string $delete): array
    {
        return [
            'label' => $label,
            'count' => preg_replace('/^DELETE FROM/', 'SELECT COUNT(*) FROM', $delete) ?? '',
            'sql' => $delete,
        ];
    }
}
