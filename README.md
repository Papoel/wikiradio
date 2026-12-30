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
- **Lots** : responsable société choisi parmi les contacts connus de l'entreprise ou les comptes responsables (saisie libre possible — un responsable saisi à la main rejoint la liste de la société pour les prochains lots), date limite de retour, PDF, sorties et retours de boîtes, demande de restitution
- **Boîtes** : registre synchronisé depuis les radiogrammes, fiche avec QR code, sorties/retours. L'admin gère les soudures de la boîte depuis sa fiche (créer/modifier/supprimer — la suppression est refusée si la soudure est rattachée à une campagne)
- **Observations sur boîtes** : tout utilisateur connecté signale un écart depuis la fiche boîte (soudure manquante, en trop, illisible) ; `Administration → Observations` liste les signalements du périmètre de l'admin (compteur « en attente » dans le menu), qui les traite et les marque traités
- **Sorties** : chaque déclaration de sortie (fiche lot, fiche boîte ou case-à-cocher de campagne) envoie au responsable du lot un mail récapitulatif des boîtes sorties avec dates, des boîtes encore aux archives, et le PDF du lot en pièce jointe
- **QR codes** : étiquettes imprimables en PDF (par localisation) — le scan ouvre la fiche boîte
- **Relances** : emails automatiques pour les emprunts en retard (emprunteur + récap admins)
- **Journal d'audit** : historique des sorties, retours et actions sur les campagnes
- **Purge de la base** : `Administration → Base de données`, réservée au super admin — purge d'un site complet, des radiogrammes/boîtes d'un site, des campagnes d'un site, des utilisateurs hors super admins ou du journal des mouvements ; chaque action affiche un aperçu des lignes touchées avant confirmation, et la purge est tracée au journal
- **Gestion des accès** : chaque utilisateur ne voit que les radiogrammes des sites qui lui sont attribués (multi-sites possible) — `Administration → Gestion des accès`. Quatre rôles : `ROLE_SUPER_ADMIN` (tous les droits, tous les sites), `ROLE_ADMIN` (admin de site : gère les accès, les imports et les sorties de boîtes de ses propres sites), `ROLE_RESPONSABLE` (responsable d'entreprise : ajoute et retire des soudures des lots dont il est le responsable depuis son panier, déclare la sortie et le retour des boîtes de son lot — pas de création de campagne ni de lot ; le lot est rattaché au compte par l'e-mail du responsable, saisi sur le lot ou rapproché automatiquement à la création du compte, et ce lien l'emporte sur son périmètre de sites : il voit les campagnes, lots et boîtes de ses lots quel que soit leur site), `ROLE_USER` (utilisateur simple : lecture seule des radiogrammes, boîtes, campagnes, lots et relances de ses sites — pas de panier, aucune action). La page `Administration → Statistiques` montre les KPI du périmètre : vue nationale pour le super admin, statistiques de ses sites pour un admin de site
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
bin/console app:create-user admin@exemple.fr --password='MotDePasse' --role=ROLE_ADMIN --site=PEN
```

Services dev :

| Service | URL |
|---|---|
| Application | `https://127.0.0.1:8000` |
| phpMyAdmin | `http://localhost:8080` |
| Mailpit | `http://localhost:8025` (SMTP `:1025`) |

## Import des données

### Depuis l'application (administrateurs)

Menu **Import** : déposer les fichiers `.xls`, `.xlsx` ou `.csv`, ou analyser le dossier `datas/`. L'analyse indique la compatibilité de chaque fichier, les doublons et les rejets, sans rien écrire. La confirmation enregistre les radiogrammes et crée les boîtes. Le bouton « Télécharger le fichier Excel regroupé » produit un classeur unique, avec une feuille des rejets.

Le bouton « Analyser le dossier datas/ » lit le dossier `datas/` du projet **sur le serveur** : rien n'est à envoyer, les fichiers y sont déposés par un autre moyen (sous-dossiers inclus). Pour utiliser un autre emplacement, définir `DATAS_DIR` dans `.env.local`.

**Erreurs à corriger** : les lignes refusées par l'analyse sont rangées d'office dans `radiogrammes_errors`. La page `/imports/erreurs` (lien « Erreurs à corriger », compteur dans le menu) les liste : « Corriger » ouvre un formulaire pré-rempli qui enregistre la soudure une fois valide, « Ignorer » écarte la ligne. La **correction en masse** applique la même valeur à un champ (ex. « Tranche ») sur les lignes cochées ou sur tout le résultat filtré ; chaque ligne est revalidée, les lignes devenues valides sont importées. Le badge du menu Import affiche le nombre de lignes en attente.

**Exporter la base** : le formulaire en bas de la page Import télécharge un Excel de toutes les soudures en base, filtré par site et par tranche (`/imports/exporter?site=PEN&tranche=1`).

`php.ini`, à la racine du projet, relève les limites d'envoi pour `symfony serve`. En production, reporter ces valeurs dans la configuration PHP.

### En ligne de commande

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
├── Controller/         # actions HTTP seulement : auth, CSRF, DTO, service, redirect
├── Dto/                # entrées de formulaires (CampagneInput, LotInput, SortieData, …)
├── Entity/             # Radiogramme, RadiogrammeError, User, Campagne, Lot, CampagneSoudure, Boite, Emprunt, Mouvement
├── Repository/         # requêtes métier (findOneByEmail via la blind index)
├── Security/           # UserProvider (recherche par tag), voters
└── Services/           # métier : EmpruntService, LotManager, AccesManager, pipeline Import/
templates/              # Twig sur mesure (base + pages métier + gabarits PDF)
```

## Tests

```bash
bin/console doctrine:database:create --env=test   # une seule fois
vendor/bin/pest -c phpunit.dist.xml
```

Les tests recréent le schéma de la base `db_wikiradio_test`.

## Sécurité : e-mails chiffrés

La colonne `users.email` est chiffrée en base (`#[Encrypted]`, composant `symfony/key-management`, encore expérimental). La recherche par e-mail passe par la blind index `email_index` : un tag HMAC déterministe calculé par le listener du bundle à chaque flush. La recherche se fait via `UserRepository::findOneByEmail()` — jamais `findOneBy(['email' => ...])`, qui ne peut pas fonctionner sur un ciphertext à nonce aléatoire.

Variables requises (`.env.local` en dev, variables réelles ou vault en prod) :

```bash
KMS_DSN="sodium://?keys[app-key]=<32 octets en base64>"   # master key : sodium+dir:///etc/kms, AWS KMS, Vault…
KMS_INDEX_KEY="<data key wrappée>"                        # blind index user-email
KMS_INDEX_KEY_ID="app-key"
KMS_STORE_SECRET="<64 car. hex>"                          # signe les data keys du store
KMS_STORE_SECRET_OLD="<ancienne valeur lors d'une rotation>"
```

Générer la master key et la data key de l'index :

```bash
php -r 'echo base64_encode(sodium_crypto_aead_xchacha20poly1305_ietf_keygen()), PHP_EOL;'
bin/console key-management:generate-data-key app-key
```

Points d'attention :

- la data key de l'index (`KMS_INDEX_KEY`) ne doit jamais changer : les tags existants deviendraient invalides ;
- `KMS_STORE_SECRET` authentifie les data keys : le changer sans reporter l'ancienne valeur dans `KMS_STORE_SECRET_OLD` rend toutes les données chiffrées illisibles. Il est volontairement indépendant d'`APP_SECRET`, qui peut donc tourner sans casser le chiffrement ;
- toute écriture sur `users` hors ORM laisse `email_index` vide et rend la ligne introuvable ;
- l'unicité des e-mails est portée par `UNIQ_IDENTIFIER_EMAIL (email_index)`, pas par la colonne chiffrée.

## Mise en production (Hostinger)

### Hébergement mutualisé (hPanel)

Prérequis : formule avec accès SSH (Premium ou supérieur) et PHP ≥ la version de `composer.json` (hPanel → *Avancé → Configuration PHP*). Vérifier aussi `php -v` en SSH : le PHP du CLI peut différer du PHP web, et il est configurable dans la même page hPanel.

1. **Déployer le code** — via SSH, cloner le dépôt hors de `public_html`, puis pointer le domaine sur `public/` :
   ```bash
   cd ~/domains/<domaine>
   git clone <dépôt> wikiradio
   cd wikiradio
   composer install --no-dev --optimize-autoloader
   ```
   Dans hPanel → *Domaines → [domaine] → Dossier racine* : `~/domains/<domaine>/wikiradio/public`. Le document root pointe ainsi sur `public/` ; le code, `.env.local` et `datas/` restent hors de portée web. Le fichier `public/.htaccess` (fourni par `symfony/apache-pack`) gère la réécriture vers `index.php` — Hostinger utilise LiteSpeed, qui lit `.htaccess` comme Apache : aucune autre configuration n'est nécessaire. Si le dossier racine ne peut pas être personnalisé et reste la racine du projet, le `.htaccess` racine du dépôt réécrit tout vers `public/` en filet de sécurité.

2. **`.env.local` sur le serveur** (jamais commité) :
   ```bash
   APP_ENV=prod
   APP_SECRET=<64 car. hex : php -r 'echo bin2hex(random_bytes(32));'>
   # vérifier au préalable la version de mariaDB depuis phpMyAdmin
   DATABASE_URL="mysql://uXXXX_user:mdp@localhost:3306/uXXXX_db?serverVersion=mariadb-10.11.0"
   MAILER_DSN="smtp://smtp.hostinger.com:465?encryption=ssl"   # ou le SMTP du compte mail Hostinger
   KMS_DSN="sodium+dir:///home/uXXXX/kms?ext=.bin"             # dossier hors webroot, chmod 700
   KMS_INDEX_KEY="<data key wrappée>"
   KMS_INDEX_KEY_ID="app-key"
   KMS_STORE_SECRET="<64 car. hex>"
   KMS_STORE_SECRET_OLD="<ancienne valeur lors d'une rotation>"
   ```
   Générer la master key dans le dossier KMS : `php -r 'file_put_contents("/home/uXXXX/kms/app-key.bin", sodium_crypto_aead_xchacha20poly1305_ietf_keygen());' chmod("/home/uXXXX/kms/app-key.bin", 0600);'`

3. **Optimiser et installer la base** :
   ```bash
   composer dump-env prod                 # fige les env dans .env.local.php
   php bin/console asset-map:compile      # compile les assets (pas de Node requis)
   php bin/console doctrine:migrations:migrate --no-interaction
   php bin/console cache:clear            # cache prod chaud
   ```

4. **Cron** (hPanel → *Avancé → Tâches cron*) : pas de processus long sur du mutualisé — la relance passe par une tâche quotidienne :
   ```
   0 7 * * *  php ~/domains/<domaine>/wikiradio/bin/console app:send-loan-reminders
   ```

5. **HTTPS** : hPanel → *Sécurité → SSL* (certificat gratuit) + forcer la redirection HTTPS.

### Variante VPS (KVM)

Mêmes fichiers et variables ; ce qui change : document root `public/` dans nginx/Apache avec PHP-FPM, certificat via certbot, et le planificateur peut tourner en continu (`messenger:consume scheduler_default` sous systemd) au lieu du cron. Les variables peuvent aussi passer par l'environnement du service plutôt que `.env.local`. Une alternative complète : Docker + `compose.yaml` du projet.

### À chaque déploiement

```bash
git pull && composer install --no-dev -o
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console asset-map:compile && php bin/console cache:clear
```

## Points métier

- **Lot** : sa date limite de retour est comprise entre le début et la fin de la campagne ; passée cette date, plus aucune sortie n'est possible
- **Tranche** : seules les valeurs numériques sont acceptées (convention EDF : 0-9, dont `9` = communs) ; les lignes sans tranche ou avec libellé partent dans `radiogrammes_errors`
- **Boîte** : aujourd'hui une boîte peut contenir plusieurs soudures et une soudure plusieurs boîtes ; objectif long terme « 1 soudure = 1 boîte » avec index lettré (`5001`, `5001-a`)
- **Liaison soudure↔boîte** : logique (numéro) pour l'instant — normalisation FK prévue
- **`oi`, `rf`, `cpp`, `csp`** : champs importés, sémantique à documenter

## Licence

Propriétaire — usage interne. Voir [LICENSE](LICENSE).
