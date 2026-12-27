<?php

declare(strict_types=1);

use App\Entity\Boite;
use App\Entity\Radiogramme;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;

beforeEach(function () {
    $this->client = self::createClient();
    $this->client->disableReboot();
    $this->em = self::getContainer()->get(EntityManagerInterface::class);

    $schema = new SchemaTool($this->em);
    $metadata = $this->em->getMetadataFactory()->getAllMetadata();
    $schema->dropSchema($metadata);
    $schema->createSchema($metadata);

    $this->admin = (new User())->setEmail('admin@wikiradio.fr')->setPassword('x')->setRoles(['ROLE_SUPER_ADMIN']);
    $this->operateur = (new User())->setEmail('responsable@wikiradio.fr')->setPassword('x')->setSites(['PEN']);
    $this->em->persist($this->admin);
    $this->em->persist($this->operateur);

    $this->radioPen = (new Radiogramme())->setSite('PEN')->setTranche(1)->setSysteme('RCP')
        ->setRepere('R100')->setTraversee('1')->setBoite('100')->setTitulaire('')->setIsIps(false)->setIsQs(false);
    $this->radioPal = (new Radiogramme())->setSite('PAL')->setTranche(2)->setSysteme('RCP')
        ->setRepere('R200')->setTraversee('2')->setBoite('200')->setTitulaire('')->setIsIps(false)->setIsQs(false);
    $this->boitePen = (new Boite())->setSite('PEN')->setNumero('100');
    $this->boitePal = (new Boite())->setSite('PAL')->setNumero('200');
    $this->em->persist($this->radioPen);
    $this->em->persist($this->radioPal);
    $this->em->persist($this->boitePen);
    $this->em->persist($this->boitePal);
    $this->em->flush();
});

it('restreint la liste des radiogrammes aux sites de l\'utilisateur', function () {
    $this->client->loginUser($this->operateur);
    $crawler = $this->client->request('GET', '/radiogrammes');

    expect($this->client->getResponse()->isSuccessful())->toBeTrue();
    expect($crawler->filter('tbody tr')->count())->toBe(1);
    expect($crawler->filter('tbody')->text())->toContain('R100');
    expect($crawler->filter('tbody')->text())->not->toContain('R200');
});

it('refuse la fiche d\'un radiogramme d\'un site non attribué', function () {
    $this->client->loginUser($this->operateur);
    $this->client->request('GET', '/radiogrammes/' . $this->radioPal->getId());
    expect($this->client->getResponse()->getStatusCode())->toBe(403);

    $this->client->request('GET', '/radiogrammes/' . $this->radioPen->getId());
    expect($this->client->getResponse()->isSuccessful())->toBeTrue();
});

it('restreint les boîtes aux sites de l\'utilisateur', function () {
    $this->client->loginUser($this->operateur);
    $crawler = $this->client->request('GET', '/boites');
    expect($crawler->filter('tbody tr')->count())->toBe(1);
    expect($crawler->filter('tbody')->text())->toContain('100');

    $this->client->request('GET', '/boites/' . $this->boitePal->getId());
    expect($this->client->getResponse()->getStatusCode())->toBe(403);
});

it('n\'affiche rien à un utilisateur sans site attribué', function () {
    $this->operateur->setSites([]);
    $this->em->flush();
    $this->client->loginUser($this->operateur);

    $crawler = $this->client->request('GET', '/radiogrammes');
    expect($crawler->filter('tbody tr')->count())->toBe(0);
});

it('laisse l\'administrateur voir tous les sites', function () {
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/radiogrammes');
    expect($crawler->filter('tbody tr')->count())->toBe(2);
});

it('interdit la gestion des accès à un non-administrateur', function () {
    $this->client->loginUser($this->operateur);
    $this->client->request('GET', '/acces');
    expect($this->client->getResponse()->getStatusCode())->toBe(403);
});

it('crée un utilisateur avec ses sites', function () {
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/acces');
    $token = $crawler->filter('form[action$="/nouveau"] input[name=_csrf_token]')->attr('value');

    $this->client->request('POST', '/acces/nouveau', [
        '_csrf_token' => $token,
        'email' => 'nouveau@wikiradio.fr',
        'nom' => 'Noémie Vasseur',
        'password' => 'MotDePasse1',
        'sites' => ['PAL'],
    ]);

    $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'nouveau@wikiradio.fr']);
    expect($user)->not->toBeNull();
    expect($user->getSites())->toBe(['PAL']);
    expect($user->getNom())->toBe('Noémie Vasseur');
    expect($user->getDisplayName())->toBe('Noémie Vasseur');
    expect($user->isAdmin())->toBeFalse();
});

it('modifie le nom d\'un utilisateur', function () {
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/acces/' . $this->operateur->getId());
    $token = $crawler->filter('input[name=_csrf_token]')->attr('value');

    $this->client->request('POST', '/acces/' . $this->operateur->getId(), [
        '_csrf_token' => $token,
        'nom' => 'Oscar Perrier',
    ]);

    $this->em->clear();
    expect($this->em->find(User::class, $this->operateur->getId())->getNom())->toBe('Oscar Perrier');
});

it('modifie les sites d\'un utilisateur existant', function () {
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/acces/' . $this->operateur->getId());
    $token = $crawler->filter('input[name=_csrf_token]')->attr('value');

    $this->client->request('POST', '/acces/' . $this->operateur->getId(), [
        '_csrf_token' => $token,
        'sites' => ['PEN', 'PAL'],
    ]);

    $this->em->clear();
    $user = $this->em->getRepository(User::class)->find($this->operateur->getId());
    expect($user->getSites())->toBe(['PEN', 'PAL']);
});

it('laisse un admin de site gérer les accès de son périmètre', function () {
    $siteAdmin = (new User())->setEmail('admin.pen@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PEN']);
    $this->em->persist($siteAdmin);
    $this->em->flush();

    $this->client->loginUser($siteAdmin);
    $crawler = $this->client->request('GET', '/acces');
    expect($this->client->getResponse()->isSuccessful())->toBeTrue();
    // Il voit l'opérateur PEN mais pas l'administrateur complet.
    expect($crawler->filter('tbody')->text())->toContain('responsable@wikiradio.fr');
    expect($crawler->filter('tbody')->text())->not->toContain('admin@wikiradio.fr');

    // Il crée un utilisateur : le site PAL demandé est écarté.
    $token = $crawler->filter('form[action$="/nouveau"] input[name=_csrf_token]')->attr('value');
    $this->client->request('POST', '/acces/nouveau', [
        '_csrf_token' => $token,
        'email' => 'tech@wikiradio.fr',
        'password' => 'MotDePasse1',
        'role' => 'ROLE_SUPER_ADMIN',
        'sites' => ['PEN', 'PAL'],
    ]);
    $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'tech@wikiradio.fr']);
    expect($user->getSites())->toBe(['PEN']);
    expect($user->getRoles())->not->toContain('ROLE_ADMIN');
});

it('accepte un site non référencé saisi librement par le super admin', function () {
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/acces');
    $token = $crawler->filter('form[action$="/nouveau"] input[name=_csrf_token]')->attr('value');

    $this->client->request('POST', '/acces/nouveau', [
        '_csrf_token' => $token,
        'email' => 'belleville@wikiradio.fr',
        'password' => 'MotDePasse1',
        'sites' => ['PEN'],
        'sites_libres' => 'bel, TRA',
    ]);

    $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'belleville@wikiradio.fr']);
    $sites = $user->getSites();
    sort($sites);
    expect($sites)->toBe(['BEL', 'PEN', 'TRA']);

    // Le site créé apparaît ensuite dans les cases proposées.
    $crawler = $this->client->request('GET', '/acces');
    $valeurs = array_map(
        static fn (\DOMElement $input): string => $input->getAttribute('value'),
        iterator_to_array($crawler->filter('input[name="sites[]"]'))
    );
    expect($valeurs)->toContain('BEL');
});

it('conserve les sites hors périmètre quand un admin de site modifie un utilisateur', function () {
    $siteAdmin = (new User())->setEmail('admin.pen@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PEN']);
    $this->em->persist($siteAdmin);
    $this->operateur->setSites(['PEN', 'PAL']);
    $this->em->flush();

    $this->client->loginUser($siteAdmin);
    $crawler = $this->client->request('GET', '/acces/' . $this->operateur->getId());
    expect($this->client->getResponse()->isSuccessful())->toBeTrue();
    // Seul PEN est proposé à l'admin de site.
    expect($crawler->filter('input[name="sites[]"]')->count())->toBe(1);

    $token = $crawler->filter('input[name=_csrf_token]')->attr('value');
    $this->client->request('POST', '/acces/' . $this->operateur->getId(), [
        '_csrf_token' => $token,
        'sites' => ['PEN'],
    ]);

    $this->em->clear();
    $user = $this->em->getRepository(User::class)->find($this->operateur->getId());
    // PAL est préservé : l'admin PEN ne gère que sa part.
    $sites = $user->getSites();
    sort($sites);
    expect($sites)->toBe(['PAL', 'PEN']);
});

it('refuse la gestion des accès à un admin de site sur un administrateur', function () {
    $siteAdmin = (new User())->setEmail('admin.pen@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PEN']);
    $this->em->persist($siteAdmin);
    $this->em->flush();

    $this->client->loginUser($siteAdmin);
    $this->client->request('GET', '/acces/' . $this->admin->getId());
    expect($this->client->getResponse()->getStatusCode())->toBe(403);
});

it('limite les radiogrammes d\'un admin de site à ses sites', function () {
    $siteAdmin = (new User())->setEmail('admin.pen@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PEN']);
    $this->em->persist($siteAdmin);
    $this->em->flush();

    $this->client->loginUser($siteAdmin);
    $crawler = $this->client->request('GET', '/radiogrammes');
    expect($crawler->filter('tbody tr')->count())->toBe(1);
    expect($crawler->filter('tbody')->text())->not->toContain('R200');
});
