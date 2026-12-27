<?php

declare(strict_types=1);

use App\Entity\Boite;
use App\Entity\Radiogramme;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;

beforeEach(function () {
    $this->client = self::createClient();
    $this->em = self::getContainer()->get(EntityManagerInterface::class);

    $schema = new SchemaTool($this->em);
    $metadata = $this->em->getMetadataFactory()->getAllMetadata();
    $schema->dropSchema($metadata);
    $schema->createSchema($metadata);

    $this->superAdmin = (new User())->setEmail('bruce@wikiradio.fr')->setPassword('x')->setRoles(['ROLE_SUPER_ADMIN']);
    $this->adminPen = (new User())->setEmail('chris@wikiradio.fr')->setPassword('x')->setRoles(['ROLE_ADMIN'])->setSites(['PEN']);
    $this->em->persist($this->superAdmin);
    $this->em->persist($this->adminPen);

    foreach (['PEN', 'PEN', 'PAL'] as $i => $site) {
        $this->em->persist((new Radiogramme())->setSite($site)->setTranche(1)->setSysteme('RCP')
            ->setRepere("R{$i}")->setTraversee('1')->setBoite("10{$i}")->setTitulaire('')->setIsIps(false)->setIsQs(false));
        $this->em->persist((new Boite())->setSite($site)->setNumero("10{$i}"));
    }
    $this->em->flush();
});

it('donne au super administrateur la vue nationale de tous les sites', function () {
    $this->client->loginUser($this->superAdmin);
    $crawler = $this->client->request('GET', '/administration');

    expect($this->client->getResponse()->isSuccessful())->toBeTrue();
    expect($crawler->filter('main')->text())->toContain('Vue nationale');
    // Les deux sites sont dans la table, avec une ligne total.
    expect($crawler->filter('tbody')->text())->toContain('PEN');
    expect($crawler->filter('tbody')->text())->toContain('PAL');
    expect($crawler->filter('tfoot')->text())->toContain('National');
    // 3 radiogrammes au total.
    expect($crawler->filter('.stat-card')->first()->text())->toContain('3');
});

it('limite les statistiques d\'un admin de site à son périmètre', function () {
    $this->client->loginUser($this->adminPen);
    $crawler = $this->client->request('GET', '/administration');

    expect($this->client->getResponse()->isSuccessful())->toBeTrue();
    expect($crawler->filter('main')->text())->toContain('PEN');
    expect($crawler->filter('main')->text())->not->toContain('Vue nationale');
    // PAL n'apparaît pas dans la table par site.
    expect($crawler->filter('tbody')->text())->not->toContain('PAL');
    // 2 radiogrammes PEN uniquement.
    expect($crawler->filter('.stat-card')->first()->text())->toContain('2');
});

it('affiche la carte Observations en attente dans les KPI et l\'accueil de l\'admin', function () {
    $boitePen = $this->em->getRepository(Boite::class)->findOneBy(['site' => 'PEN', 'numero' => '100']);
    $this->em->persist((new \App\Entity\Observation())->setBoite($boitePen)->setAuteur($this->adminPen)->setTexte('Écart PEN'));
    $obsTraitee = (new \App\Entity\Observation())->setBoite($boitePen)->setAuteur($this->adminPen)
        ->setTexte('Ancien')->marquerTraitee($this->adminPen);
    $this->em->persist($obsTraitee);
    $this->em->flush();

    $this->client->loginUser($this->adminPen);
    $crawler = $this->client->request('GET', '/administration');
    expect($crawler->filter('.stats-grid')->text())->toContain('Observations en attente')
        ->and($crawler->filter('.stats-grid')->text())->toContain('1 traitée(s)');

    $crawler = $this->client->request('GET', '/');
    expect($crawler->filter('.stats-grid')->text())->toContain('Observations en attente');
});

it('affiche la carte Observations cliquable à un utilisateur simple', function () {
    $operateur = (new User())->setEmail('op@wikiradio.fr')->setPassword('x')->setRoles(['ROLE_USER'])->setSites(['PEN']);
    $this->em->persist($operateur);
    $boitePen = $this->em->getRepository(Boite::class)->findOneBy(['site' => 'PEN', 'numero' => '100']);
    $this->em->persist((new \App\Entity\Observation())->setBoite($boitePen)->setAuteur($operateur)->setTexte('Écart'));
    $this->em->flush();

    $this->client->loginUser($operateur);
    $crawler = $this->client->request('GET', '/');
    expect($crawler->filter('.stats-grid')->text())->toContain('Observations en attente');
    // La carte mène à la liste en lecture seule.
    expect($crawler->filter('.stats-grid a[href="/observations"]')->count())->toBe(1);
});

it('interdit les statistiques à un utilisateur simple', function () {
    $operateur = (new User())->setEmail('op@wikiradio.fr')->setPassword('x')->setSites(['PEN']);
    $this->em->persist($operateur);
    $this->em->flush();
    $this->client->loginUser($operateur);

    $this->client->request('GET', '/administration');
    expect($this->client->getResponse()->getStatusCode())->toBe(403);
});
