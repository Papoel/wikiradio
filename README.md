# WikiRadio

<div align="center">
  <img src="https://img.shields.io/badge/Symfony-8.2-green" alt="Symfony 8.2">
  <img src="https://img.shields.io/badge/PHP-8.4+-blue" alt="PHP 8.4+">
  <img src="https://img.shields.io/badge/MariaDB-13-blue" alt="MariaDB 13">
  <img src="https://img.shields.io/badge/License-Proprietary-red" alt="License">
</div>

<div align="center">
  <h3>Système de gestion des archives de films radiographiques (centrales nucléaires)</h3>
</div>

---

## Présentation

WikiRadio gère l'inventaire des radiogrammes (clichés de soudures) archivés en boîtes. À chaque arrêt de tranche ou programme de maintenance, des tirs radio sont réalisés : l'application permet de constituer la liste des soudures à tirer et d'éditer le PDF remis aux entreprises (localisation + numéro de boîte), puis de suivre la sortie et le retour physique des boîtes aux archives.

## Fonctionnalités

- **Import de données** : fichiers CSV et Excel (`.xls`/`.xlsx`) hétérogènes — normalisation des en-têtes, déduplication par clé composite, journal des rejets
- **Recherche** : liste paginée de radiogrammes avec filtres (site, tranche, système, visite, année, repère, iso, boîte, travée, armoire) — URLs partageables
- **Panier** : cumul de soudures au fil des recherches puis affectation à une campagne
- **Campagnes de tir** : listes ordonnées de soudures, réparties en lots (un par entreprise, selon la LAE)
- **Lots** : responsable société, date limite de retour, PDF, sorties et retours de boîtes, demande de restitution
- **Boîtes** : registre synchronisé depuis les radiogrammes, fiche avec QR code, sorties/retours
- **QR codes** : étiquettes imprimables en PDF (par localisation) — le scan ouvre la fiche boîte
- **Relances** : emails automatiques pour les emprunts en retard (emprunteur + récap admins)
- **Journal d'audit** : historique des sorties, retours et actions sur les campagnes
- **Dashboard** : compteurs réels + emprunts en retard + emprunts en cours

## Stack

- Symfony 8.2 / PHP 8.4+, Doctrine ORM, Twig, Asset Mapper
- MariaDB 13, phpMyAdmin, Mailpit (dev)
- dompdf (PDF), endroid/qr-code, league/csv, PhpSpreadsheet
- Pest (tests), PHPStan/Psalm/PHPCS via `jakzal/phpqa`

## Prérequis

- PHP 8.4+ avec Composer, Symfony CLI
- Docker + Docker Compose (MariaDB, phpMyAdmin, Mailpit)
- Make

## Installation

```bash
make docker-up     # MariaDB + phpMyAdmin + Mailpit
make install       # composer install
make db-setup      # crée la BDD + migrations
symfony serve      # → https://127.0.0.1:8000
```

Créer le premier utilisateur :

```bash
bin/console app:create-user admin@exemple.fr --password='MotDePasse' --role=ROLE_ADMIN
```

Services dev :

| Service | URL |
|---|---|
| Application | `https://127.0.0.1:8000` |
| phpMyAdmin | `http://localhost:8080` |
| Mailpit | `http://localhost:8025` (SMTP `:1025`) |

## Import des données

Déposez les fichiers dans `datas/` (gitignoré — CSV et `.xls` dans des sous-dossiers sont scannés récursivement) :

```bash
bin/console app:import-radiogrammes --site=PEN                    # tout le dossier
bin/console app:import-radiogrammes TR1TRAVEE1/fichier.xls -s PEN # un fichier
make import-radiogrammes SITE=PEN                                 # via Make
bin/console app:sync-boites                                       # régénère le registre des boîtes
```

Le site est **obligatoire** (absent des fichiers) — il préfixe la clé de déduplication pour une exploitation multi-sites.

Les lignes rejetées atterrissent dans `radiogrammes_errors` :

```bash
bin/console app:export-radiogramme-errors -o exports/erreurs.csv
bin/console app:clean-radiogramme-errors --dry-run
```

## Relances

Pour chaque lot dont des boîtes sont sorties : demande de restitution à J-7, rappel à J, puis chaque semaine de retard. Le responsable société reçoit le message, le créateur de la campagne est en copie. La page Relances (menu) liste les boîtes sorties et permet une relance manuelle. La page du lot affiche aussi l'historique de ses envois.

L'envoi automatique a lieu à 7 h (Europe/Paris) par Symfony Scheduler. Un processus doit tourner en permanence :

```bash
symfony console messenger:consume scheduler_default
```

En développement, `symfony serve` le lance (voir `.symfony.local.yaml`). En production, il faut le confier à un superviseur (systemd, supervisor).

## Commandes utiles

```bash
bin/console app:send-loan-reminders [--dry-run]   # relances dues, envoyées aussi à 7 h par le planificateur
bin/console app:sync-boites                       # resynchronise boîtes ↔ radiogrammes
bin/console app:create-user email@x.fr            # nouvel utilisateur
make table-count                                  # comptage par table dans le conteneur
make before-commit                                # chaîne qualité → TODO-BEFORE-COMMIT.md
```

## Structure

```text
datas/                  # fichiers sources (gitignoré) : *.csv + TR*/ **/*.xls
src/
├── Command/            # import, erreurs, boîtes, relances, utilisateurs
├── Controller/         # Home, Radiogramme, Panier, Campagne, Lot, Boîte, Mouvement, Security
├── Entity/             # Radiogramme, RadiogrammeError, User, Campagne, Lot, CampagneSoudure, Boite, Emprunt, Mouvement
├── Repository/         # requêtes métier
└── Services/           # ImportDataService, BasketService, AuditLogger
templates/              # Twig sur mesure (base + pages métier + gabarits PDF)
```

## Tests

```bash
bin/console doctrine:database:create --env=test   # une seule fois
vendor/bin/pest -c phpunit.dist.xml
```

Les tests recréent le schéma de la base `db_wikiradio_test`.

## Points métier

- **Lot** : sa date limite de retour est comprise entre le début et la fin de la campagne ; passée cette date, plus aucune sortie n'est possible
- **Tranche** : seules les valeurs numériques sont acceptées (convention EDF : 0-9, dont `9` = communs) ; les lignes sans tranche ou avec libellé partent dans `radiogrammes_errors`
- **Boîte** : aujourd'hui une boîte peut contenir plusieurs soudures et une soudure plusieurs boîtes ; objectif long terme « 1 soudure = 1 boîte » avec index lettré (`5001`, `5001-a`)
- **Liaison soudure↔boîte** : logique (numéro) pour l'instant — normalisation FK prévue
- **`oi`, `rf`, `cpp`, `csp`** : champs importés, sémantique à documenter

## Licence

Propriétaire — usage interne.
