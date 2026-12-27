<?php

declare(strict_types=1);

use App\Entity\Boite;
use App\Entity\Campagne;
use App\Entity\CampagneSoudure;
use App\Entity\Lot;
use App\Entity\Observation;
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
    $this->pascal = (new User())->setEmail('pascal@test.fr')->setPassword('x')
        ->setRoles(['ROLE_USER'])->setSites(['PEN']);
    $this->em->persist($this->admin);
    $this->em->persist($this->pascal);

    $this->boite = (new Boite())->setSite('PEN')->setNumero('100')
        ->setTraversee('T1')->setArmoire('A1')->setEtagere('E1');
    $this->em->persist($this->boite);

    $this->soudure = (new Radiogramme())->setSite('PEN')->setTranche(1)->setSysteme('RRI')
        ->setRepere('R100')->setTraversee('T1')->setBoite('100')->setTitulaire('EDF')
        ->setIsIps(false)->setIsQs(false);
    $this->em->persist($this->soudure);
    $this->em->flush();
});

test('la fiche boîte affiche le total de soudures et les actions admin', function () {
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/boites/' . $this->boite->getId());

    self::assertSelectorTextContains('main', 'Soudures dans cette boîte (1)');
    expect($crawler->selectLink('Ajouter une soudure')->count())->toBe(1)
        ->and($crawler->selectLink('Modifier')->count())->toBe(1);
});

test('l\'admin crée une soudure dans la boîte', function () {
    $this->client->loginUser($this->admin);

    $crawler = $this->client->request('GET', '/boites/' . $this->boite->getId() . '/soudures/nouvelle');
    $this->client->submit($crawler->selectButton('Ajouter la soudure')->form(), [
        'tranche' => '2',
        'systeme' => 'RRI',
        'repere' => 'R999',
        'traversee' => 'T1',
        'boite' => '100',
        'titulaire' => 'EDF',
    ]);
    self::assertResponseRedirects('/boites/' . $this->boite->getId());

    $this->em->clear();
    $nouvelle = $this->em->getRepository(Radiogramme::class)->findOneBy(['repere' => 'R999']);
    expect($nouvelle)->not->toBeNull()
        ->and($nouvelle->getSite())->toBe('PEN')
        ->and($nouvelle->getTranche())->toBe(2)
        ->and($nouvelle->getUniqueValue())->toContain('R999');
});

test('l\'admin modifie une soudure', function () {
    $this->client->loginUser($this->admin);

    $crawler = $this->client->request('GET', '/boites/' . $this->boite->getId() . '/soudures/' . $this->soudure->getId() . '/modifier');
    $this->client->submit($crawler->selectButton('Enregistrer')->form(), [
        'tranche' => '1',
        'systeme' => 'RCP',
        'repere' => 'R100-BIS',
        'traversee' => 'T2',
        'boite' => '100',
        'titulaire' => 'EDF',
        'is_ips' => '1',
    ]);

    $this->em->clear();
    $r = $this->em->find(Radiogramme::class, $this->soudure->getId());
    expect($r->getSysteme())->toBe('RCP')
        ->and($r->getRepere())->toBe('R100-BIS')
        ->and($r->getTraversee())->toBe('T2')
        ->and($r->isIps())->toBeTrue();
});

test('l\'admin supprime une soudure non rattachée à une campagne', function () {
    $this->client->loginUser($this->admin);

    $crawler = $this->client->request('GET', '/boites/' . $this->boite->getId());
    $form = $crawler->filter('form[action$="/supprimer"]')->form();
    $this->client->request('POST', $form->getUri(), $form->getPhpValues());
    self::assertResponseRedirects('/boites/' . $this->boite->getId());

    expect($this->em->getRepository(Radiogramme::class)->findAll())->toBeEmpty();
});

test('la suppression d\'une soudure rattachée à une campagne est refusée', function () {
    $campagne = (new Campagne())->setNom('PEN-TEST')->setSite('PEN')->setCreatedBy($this->admin);
    $this->em->persist($campagne);
    $campagne->addSoudure((new CampagneSoudure())->setRadiogramme($this->soudure)->setPosition(1));
    $this->em->flush();

    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/boites/' . $this->boite->getId());
    $form = $crawler->filter('form[action$="/supprimer"]')->form();
    $this->client->request('POST', $form->getUri(), $form->getPhpValues());

    $this->client->followRedirect();
    self::assertSelectorTextContains('.alert', 'campagne');
    expect($this->em->find(Radiogramme::class, $this->soudure->getId()))->not->toBeNull();
});

test('un utilisateur simple n\'a pas le CRUD des soudures', function () {
    $this->client->loginUser($this->pascal);

    $crawler = $this->client->request('GET', '/boites/' . $this->boite->getId());
    expect($crawler->selectLink('Ajouter une soudure')->count())->toBe(0)
        ->and($crawler->selectLink('Modifier')->count())->toBe(0);

    $this->client->request('GET', '/boites/' . $this->boite->getId() . '/soudures/nouvelle');
    expect($this->client->getResponse()->getStatusCode())->toBe(403);
    $this->client->request('GET', '/boites/' . $this->boite->getId() . '/soudures/' . $this->soudure->getId() . '/modifier');
    expect($this->client->getResponse()->getStatusCode())->toBe(403);
});

test('un utilisateur dépose une observation et l\'admin la traite', function () {
    // Pascal signale un écart sur la boîte.
    $this->client->loginUser($this->pascal);
    $crawler = $this->client->request('GET', '/boites/' . $this->boite->getId());
    $this->client->submit($crawler->selectButton('Envoyer l\'observation')->form(), [
        'texte' => '5 soudures attendues, 4 seulement présentes.',
    ]);
    self::assertResponseRedirects('/boites/' . $this->boite->getId());

    // Le signalement apparaît sur la fiche.
    $this->client->request('GET', '/boites/' . $this->boite->getId());
    self::assertSelectorTextContains('main', '5 soudures attendues');

    // L'admin la voit dans l'onglet Observations et la traite avec un commentaire.
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/observations');
    self::assertSelectorTextContains('main', 'pascal@test.fr');
    $this->client->submit($crawler->selectButton('Marquer traitée')->form(), [
        'reponse' => 'Soudure 700 supprimée de la base.',
    ]);

    $this->em->clear();
    $obs = $this->em->getRepository(Observation::class)->findAll()[0];
    expect($obs->getStatut())->toBe(Observation::STATUT_TRAITEE)
        ->and($obs->getTraiteePar()->getEmail())->toBe('admin@wikiradio.fr')
        ->and($obs->getReponse())->toBe('Soudure 700 supprimée de la base.');

    // Le commentaire de traitement est visible par l'auteur.
    $this->client->loginUser($this->pascal);
    $this->client->request('GET', '/observations');
    self::assertSelectorTextContains('main', 'Soudure 700 supprimée de la base.');
});

test('la page Observations est en lecture seule pour un utilisateur simple', function () {
    $this->em->persist((new Observation())->setBoite($this->boite)->setAuteur($this->pascal)->setTexte('Écart'));
    $this->em->flush();

    $this->client->loginUser($this->pascal);
    $crawler = $this->client->request('GET', '/observations');

    expect($this->client->getResponse()->isSuccessful())->toBeTrue()
        ->and($crawler->filter('main')->text())->toContain('Écart')
        ->and($crawler->selectButton('Marquer traitée')->count())->toBe(0);

    // Le traitement reste réservé aux admins.
    $obs = $this->em->getRepository(Observation::class)->findAll()[0];
    $this->client->request('POST', '/observations/' . $obs->getId() . '/traiter');
    expect($this->client->getResponse()->getStatusCode())->toBe(403);
});

test('l\'admin remet en attente une observation traitée par erreur', function () {
    $obs = (new Observation())->setBoite($this->boite)->setAuteur($this->pascal)
        ->setTexte('Écart')->marquerTraitee($this->admin, 'Corrigé');
    $this->em->persist($obs);
    $this->em->flush();

    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/observations?statut=traitee');
    $this->client->submit($crawler->selectButton('Remettre en attente')->form());

    $this->em->clear();
    $obs = $this->em->find(Observation::class, $obs->getId());
    expect($obs->getStatut())->toBe(Observation::STATUT_EN_ATTENTE)
        ->and($obs->getTraiteeLe())->toBeNull()
        ->and($obs->getTraiteePar())->toBeNull()
        ->and($obs->getReponse())->toBeNull();
});

test('l\'admin ne voit que les observations de ses sites', function () {
    $boitePal = (new Boite())->setSite('PAL')->setNumero('400');
    $autre = (new User())->setEmail('autre@test.fr')->setPassword('x')->setRoles(['ROLE_USER'])->setSites(['PAL']);
    $this->em->persist($boitePal);
    $this->em->persist($autre);
    $this->em->persist((new Observation())->setBoite($boitePal)->setAuteur($autre)->setTexte('Écart PAL'));
    $this->em->flush();

    $adminPen = (new User())->setEmail('admin.pen@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PEN']);
    $this->em->persist($adminPen);
    $this->em->flush();

    $this->client->loginUser($adminPen);
    $this->client->request('GET', '/observations');
    self::assertSelectorTextNotContains('main', 'Écart PAL');
});
