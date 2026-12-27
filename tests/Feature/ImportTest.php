<?php

declare(strict_types=1);

use App\Entity\Boite;
use App\Entity\Radiogramme;
use App\Entity\RadiogrammeError;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\File\UploadedFile;

const CLASSEUR = [
    ['CLASSEMENT FILMS CONSTRUCTION'],
    ['Tr', 'SE', 'Iso', 'Soudure', 'Trav', 'Arm', 'Etag', 'Boite', 'Date', 'Société'],
    ['1', 'RCP', '001', '=A1', '3', 'AB', '5', '1944', '45658', 'ENDEL'],
    ['1', 'RCP', '001', '=A1', '3', 'AB', '5', '1944', '45658', 'ENDEL'],
    ['TEM', 'RCP', '002', 'M2', '3', 'AB', '5', '1945', 'févr.-23', ''],
];

beforeEach(function () {
    $this->client = self::createClient();
    $this->em = self::getContainer()->get(EntityManagerInterface::class);

    $schema = new SchemaTool($this->em);
    $metadata = $this->em->getMetadataFactory()->getAllMetadata();
    $schema->dropSchema($metadata);
    $schema->createSchema($metadata);

    $user = (new User())->setEmail('admin@wikiradio.fr')->setPassword('x')->setRoles(['ROLE_SUPER_ADMIN']);
    $this->em->persist($user);
    $this->em->flush();
    $this->client->loginUser($user);
});

/**
 * @param list<list<string>> $lignes
 */
function classeur(array $lignes): string
{
    $path = tempnam(sys_get_temp_dir(), 'imp') . '.xlsx';
    $writer = new Writer();
    $writer->openToFile($path);
    foreach ($lignes as $ligne) {
        // « =A1 » doit rester un texte dans le fichier source, pas une formule.
        $writer->addRow(new Row(array_map(static fn (string $v): Cell => Cell::fromValue($v, detectFormulas: false), $ligne)));
    }
    $writer->close();

    return $path;
}

function analyser(object $test, array $fichiers): void
{
    $crawler = $test->client->request('GET', '/imports');
    $token = $crawler->filter('input[name=_csrf_token]')->attr('value');
    $uploads = array_map(static fn (string $path): UploadedFile => new UploadedFile($path, basename($path), null, null, true), $fichiers);
    $test->client->request('POST', '/imports/analyse', ['_csrf_token' => $token, 'site' => 'pen', 'source' => 'upload'], ['fichiers' => $uploads]);
    $test->client->followRedirect();
}

test('l\'analyse vérifie les fichiers sans rien écrire', function () {
    analyser($this, [classeur(CLASSEUR), classeur([['Nom', 'Prénom', 'Ville'], ['a', 'b', 'c']])]);

    self::assertSelectorTextContains('main', 'Importer 1 radiogrammes');
    self::assertSelectorTextContains('main', 'Tranche non numérique : 1');
    self::assertSelectorTextContains('main', 'Incompatible');
    expect($this->em->getRepository(Radiogramme::class)->count())->toBe(0);
});

test('la confirmation enregistre les soudures et les boîtes, puis met à jour au second import', function () {
    analyser($this, [classeur(CLASSEUR)]);
    $this->client->submitForm('Importer 1 radiogrammes');
    $this->client->followRedirect();
    self::assertSelectorTextContains('main', 'Import terminé');

    $radiogrammes = $this->em->getRepository(Radiogramme::class)->findAll();
    expect($radiogrammes)->toHaveCount(1)
        ->and($radiogrammes[0]->getSite())->toBe('PEN')
        ->and($radiogrammes[0]->getRepere())->toBe('=A1')
        ->and($radiogrammes[0]->getDate()->format('d/m/Y'))->toBe('01/01/2025')
        ->and($radiogrammes[0]->getTitulaire())->toBe('ENDEL')
        ->and($radiogrammes[0]->getUniqueValue())->toBe($radiogrammes[0]->calculateUniqueValue())
        ->and($this->em->getRepository(Boite::class)->findOneBy(['numero' => '1944']))->not->toBeNull();

    analyser($this, [classeur(CLASSEUR)]);
    $this->client->submitForm('Importer 1 radiogrammes');
    expect($this->em->getRepository(Radiogramme::class)->count())->toBe(1);
});

test('le fichier regroupé contient les soudures sans doublon et les rejets', function () {
    analyser($this, [classeur(CLASSEUR)]);
    $this->client->clickLink('Télécharger le fichier Excel regroupé');

    $reader = new Reader();
    $reader->open($this->client->getResponse()->getFile()->getPathname());
    $feuilles = [];
    foreach ($reader->getSheetIterator() as $feuille) {
        foreach ($feuille->getRowIterator() as $ligne) {
            $feuilles[$feuille->getName()][] = $ligne->toArray();
        }
    }
    $reader->close();

    expect($feuilles['Radiogrammes'])->toHaveCount(2)
        ->and($feuilles['Radiogrammes'][1][7])->toBe('=A1')
        ->and($feuilles['Rejets'])->toHaveCount(2);
});

test('les lignes rejetées se corrigent depuis la page Erreurs', function () {
    analyser($this, [classeur(CLASSEUR)]);
    // Les rejets sont rangés pour correction dès l'analyse.
    expect($this->em->getRepository(RadiogrammeError::class)->findUnresolved())->toHaveCount(1);

    $this->client->request('GET', '/imports/erreurs');
    self::assertSelectorTextContains('main', '1 ligne(s) rejetée(s)');
    self::assertSelectorTextContains('main', 'Tranche non numérique · 1');
    $this->client->clickLink('Corriger');
    self::assertSelectorTextContains('main', 'Tranche non numérique');

    // Correction refusée : la tranche reste non numérique
    $this->client->submitForm('Valider la correction', ['record[tranche]' => 'abc']);
    self::assertSelectorTextContains('main', 'La correction est encore refusée');

    // Correction acceptée : la soudure et sa boîte sont créées, l'erreur est résolue
    $this->client->submitForm('Valider la correction', ['record[tranche]' => '2']);
    $this->client->followRedirect();
    self::assertSelectorTextContains('main', 'Aucune ligne rejetée en attente de correction.');

    $radiogramme = $this->em->getRepository(Radiogramme::class)->findOneBy(['repere' => 'M2']);
    expect($radiogramme)->not->toBeNull()
        ->and($radiogramme->getTranche())->toBe(2)
        ->and($this->em->getRepository(Boite::class)->findOneBy(['numero' => '1945']))->not->toBeNull()
        ->and($this->em->getRepository(RadiogrammeError::class)->findUnresolved())->toHaveCount(0);
});

test('les lignes rejetées peuvent être écartées sans import', function () {
    analyser($this, [classeur(CLASSEUR)]);
    $crawler = $this->client->request('GET', '/imports/erreurs');

    $this->client->request('POST', '/imports/erreurs/ignorer', [
        'ids' => [$this->em->getRepository(RadiogrammeError::class)->findUnresolved()[0]->getId()],
        '_csrf_token' => $crawler->filter('input[name=_csrf_token]')->attr('value'),
    ]);
    expect($this->em->getRepository(RadiogrammeError::class)->findUnresolved())->toHaveCount(0)
        ->and($this->em->getRepository(Radiogramme::class)->count())->toBe(0);
});

test('les rejets ne sont enregistrés qu\'une fois par ligne de fichier', function () {
    $fichier = classeur(CLASSEUR);
    analyser($this, [$fichier]);
    expect($this->em->getRepository(RadiogrammeError::class)->findUnresolved())->toHaveCount(1);

    // Nouvelle analyse du même fichier : la même ligne rejetée est remplacée, pas doublonnée.
    analyser($this, [$fichier]);
    $this->em->clear();
    expect($this->em->getRepository(RadiogrammeError::class)->findUnresolved())->toHaveCount(1);
});

test('la correction en masse applique un champ à toutes les lignes filtrées', function () {
    analyser($this, [classeur(CLASSEUR)]);
    $crawler = $this->client->request('GET', '/imports/erreurs');

    $this->client->request('POST', '/imports/erreurs/correction', [
        '_csrf_token' => $crawler->filter('input[name=_csrf_token]')->attr('value'),
        'masse' => ['champ' => 'tranche', 'valeur' => '4', 'portee' => 'filtre', 'motif' => '', 'fichier' => ''],
    ]);
    $this->em->clear();

    expect($this->em->getRepository(RadiogrammeError::class)->findUnresolved())->toHaveCount(0)
        ->and($this->em->getRepository(Radiogramme::class)->findOneBy(['repere' => 'M2'])->getTranche())->toBe(4);
});

test('la correction en masse peut rester sur les lignes cochées', function () {
    $lignes = CLASSEUR;
    $lignes[] = ['XX', 'ASG', '003', 'N3', '4', 'CD', '6', '1950', 'janv-24', 'ONET'];
    analyser($this, [classeur($lignes)]);
    $crawler = $this->client->request('GET', '/imports/erreurs');

    $ids = array_map(
        static fn (RadiogrammeError $e): int => $e->getId(),
        $this->em->getRepository(RadiogrammeError::class)->findUnresolved()
    );
    $this->client->request('POST', '/imports/erreurs/correction', [
        '_csrf_token' => $crawler->filter('input[name=_csrf_token]')->attr('value'),
        'ids' => [$ids[0]],
        'masse' => ['champ' => 'tranche', 'valeur' => '3', 'portee' => 'selection', 'motif' => '', 'fichier' => ''],
    ]);
    $this->em->clear();

    expect($this->em->getRepository(RadiogrammeError::class)->findUnresolved())->toHaveCount(1)
        ->and($this->em->getRepository(Radiogramme::class)->count())->toBe(1);
});

test('l\'export de la base produit un fichier Excel par tranche ou complet', function () {
    analyser($this, [classeur(CLASSEUR)]);
    $this->client->submitForm('Importer 1 radiogrammes');
    $this->client->request('GET', '/imports/exporter?site=PEN&tranche=1');

    $reader = new Reader();
    $reader->open($this->client->getResponse()->getFile()->getPathname());
    $lignes = [];
    foreach ($reader->getSheetIterator()->current()->getRowIterator() as $ligne) {
        $lignes[] = $ligne->toArray();
    }
    $reader->close();

    expect($lignes)->toHaveCount(2)
        ->and($lignes[1][7])->toBe('=A1')
        ->and($lignes[1][12])->toBe('1944');
});

test('l\'import est réservé aux administrateurs', function () {
    $operateur = (new User())->setEmail('op@wikiradio.fr')->setPassword('x')->setRoles([]);
    $this->em->persist($operateur);
    $this->em->flush();
    $this->client->loginUser($operateur);

    $this->client->request('GET', '/imports');
    self::assertResponseStatusCodeSame(403);
});

test('un admin de site importe et exporte ses sites, pas les autres', function () {
    $adminPen = (new User())->setEmail('admin.pen@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PEN']);
    $this->em->persist($adminPen);
    $this->em->flush();
    $this->client->loginUser($adminPen);

    // Son site : l'analyse fonctionne.
    analyser($this, [classeur(CLASSEUR)]);
    self::assertSelectorTextContains('main', 'Importer 1 radiogrammes');

    // Un autre site : l'analyse est refusée.
    $crawler = $this->client->request('GET', '/imports');
    $token = $crawler->filter('input[name=_csrf_token]')->attr('value');
    $fichier = classeur(CLASSEUR);
    $this->client->request('POST', '/imports/analyse', ['_csrf_token' => $token, 'site' => 'PAL', 'source' => 'upload'], [
        'fichiers' => [new UploadedFile($fichier, basename($fichier), null, null, true)],
    ]);
    self::assertResponseStatusCodeSame(403);

    // Export : son site OK, un autre site refusé.
    $this->client->request('GET', '/imports/exporter?site=PEN');
    expect($this->client->getResponse()->isSuccessful())->toBeTrue();
    $this->client->request('GET', '/imports/exporter?site=PAL');
    self::assertResponseStatusCodeSame(403);

    // Le journal des mouvements reste réservé au super administrateur.
    $this->client->request('GET', '/mouvements');
    self::assertResponseStatusCodeSame(403);
});

test('les erreurs d\'import d\'un admin de site sont limitées à ses sites', function () {
    // Une erreur PEN et une erreur PAL en base.
    foreach (['PEN' => 'rejet-pen.xlsx', 'PAL' => 'rejet-pal.xlsx'] as $site => $fichier) {
        $erreur = (new RadiogrammeError())
            ->setSite($site)->setTranche(1)->setSysteme('RCP')->setRepere('X')->setBoite('1')
            ->setFichier($fichier)->setLigneSource(1)
            ->setErrorType('Tranche vide')->setErrorMessage('Tranche vide')
            ->setDonnees(['tranche' => '', 'repere' => 'X', 'boite' => '1']);
        $this->em->persist($erreur);
    }
    $this->em->flush();

    $adminPen = (new User())->setEmail('admin.pen@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PEN']);
    $this->em->persist($adminPen);
    $this->em->flush();
    $this->client->loginUser($adminPen);

    $crawler = $this->client->request('GET', '/imports/erreurs');
    expect($crawler->filter('tbody')->text())->toContain('rejet-pen.xlsx');
    expect($crawler->filter('tbody')->text())->not->toContain('rejet-pal.xlsx');

    // La correction d'une erreur hors périmètre est refusée.
    $erreurPal = $this->em->getRepository(RadiogrammeError::class)->findOneBy(['fichier' => 'rejet-pal.xlsx']);
    $this->client->request('GET', '/imports/erreurs/' . $erreurPal->getId());
    self::assertResponseStatusCodeSame(403);
});

test('le champ site de l\'import suit le rôle de l\'utilisateur', function () {
    // Super admin : saisie libre avec datalist des sites connus.
    $crawler = $this->client->request('GET', '/imports');
    expect($crawler->filter('input#site[name=site][list=sites]')->count())->toBe(1)
        ->and($crawler->filter('select#site')->count())->toBe(0);

    // Admin mono-site : le site est verrouillé, rien à choisir.
    $adminPen = (new User())->setEmail('admin.pen@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PEN']);
    $this->em->persist($adminPen);
    $this->em->flush();
    $this->client->loginUser($adminPen);

    $crawler = $this->client->request('GET', '/imports');
    expect($crawler->filter('select#site')->count())->toBe(0)
        ->and($crawler->filter('input#site[disabled]')->attr('value'))->toBe('PEN')
        ->and($crawler->filter('input[name=site][type=hidden]')->attr('value'))->toBe('PEN');

    // Admin multi-sites : select limité à ses sites attribués, même vides.
    $multi = (new User())->setEmail('multi@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PAL', 'PEN']);
    $this->em->persist($multi);
    $this->em->flush();
    $this->client->loginUser($multi);

    $crawler = $this->client->request('GET', '/imports');
    $options = $crawler->filter('select#site option')->extract(['value']);
    expect($options)->toBe(['', 'PAL', 'PEN']);
});
