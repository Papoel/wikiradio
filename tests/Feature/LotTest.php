<?php

declare(strict_types=1);

use App\Entity\Boite;
use App\Entity\Campagne;
use App\Entity\CampagneSoudure;
use App\Entity\Emprunt;
use App\Entity\Lot;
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

    $user = (new User())->setEmail('test@wikiradio.fr')->setPassword('x')->setRoles(['ROLE_ADMIN']);
    $this->campagne = (new Campagne())->setNom('1P2728')->setSite('PEN')->setCreatedBy($user)
        ->setDateDebut(new DateTimeImmutable('2099-06-07'))
        ->setDateFin(new DateTimeImmutable('2099-08-24'));
    $this->em->persist($user);
    $this->em->persist($this->campagne);

    $this->lots = [];
    $this->boites = [];
    foreach ([['ENDEL', '100', '2099-06-30'], ['ONET', '200', '2099-07-19']] as $position => [$entreprise, $numero, $limite]) {
        $lot = (new Lot())->setEntreprise($entreprise)->setResponsableEmail(strtolower($entreprise) . '@example.com')
            ->setDateRetourPrevue(new DateTimeImmutable($limite));
        $this->campagne->addLot($lot);

        $radiogramme = (new Radiogramme())->setSite('PEN')->setTranche(1)->setSysteme('RCP')
            ->setRepere("R{$numero}")->setTraversee('1')->setBoite($numero)->setTitulaire('')
            ->setIsIps(false)->setIsQs(false);
        $soudure = (new CampagneSoudure())->setRadiogramme($radiogramme)->setLot($lot)->setPosition($position + 1);
        $this->campagne->addSoudure($soudure);
        $lot->getSoudures()->add($soudure);

        $boite = (new Boite())->setSite('PEN')->setNumero($numero);
        $this->em->persist($radiogramme);
        $this->em->persist($boite);
        $this->lots[$entreprise] = $lot;
        $this->boites[$entreprise] = $boite;
    }
    $this->em->flush();
    $this->client->loginUser($user);
});

function sortir(object $test, string $entreprise, array $boites, string $retour): void
{
    $crawler = $test->client->request('GET', '/lots/' . $test->lots[$entreprise]->getId());
    $form = $crawler->selectButton('Sortir les boîtes cochées')->form();
    $values = $form->getPhpValues();
    $values['boites'] = array_map(static fn (Boite $b): int => $b->getId(), $boites);
    $values['date_retour_prevue'] = $retour;
    $test->client->request('POST', $form->getUri(), $values);
}

test('la sortie utilise le responsable et la date limite du lot', function () {
    sortir($this, 'ENDEL', [$this->boites['ENDEL']], '2099-06-20');

    $emprunts = $this->em->getRepository(Emprunt::class)->findAll();
    expect($emprunts)->toHaveCount(1)
        ->and($emprunts[0]->getEntreprise())->toBe('ENDEL')
        ->and($emprunts[0]->getEmprunteurEmail())->toBe('endel@example.com')
        ->and($emprunts[0]->getLot()->getId())->toBe($this->lots['ENDEL']->getId())
        ->and($emprunts[0]->getDateRetourPrevue()->format('Y-m-d'))->toBe('2099-06-20');
    self::assertEmailCount(1);
});

test('un retour prévu après la date limite du lot est refusé', function () {
    sortir($this, 'ENDEL', [$this->boites['ENDEL']], '2099-07-01');

    expect($this->em->getRepository(Emprunt::class)->findAll())->toBeEmpty();
});

test('un lot ne peut pas sortir la boîte d\'un autre lot', function () {
    sortir($this, 'ENDEL', [$this->boites['ONET']], '2099-06-20');

    expect($this->em->getRepository(Emprunt::class)->findAll())->toBeEmpty();
});

test('la date limite d\'un lot ne dépasse pas la fin de la campagne', function () {
    $this->client->request('GET', '/lots/' . $this->lots['ENDEL']->getId() . '/modifier');
    $this->client->submitForm('Enregistrer', ['date_retour_prevue' => '2099-09-01']);

    self::assertSelectorTextContains('body', 'dépasse la fin de la campagne');
});

test('les emprunts en cours suivent la nouvelle date limite du lot', function () {
    sortir($this, 'ENDEL', [$this->boites['ENDEL']], '2099-06-30');

    $this->client->request('GET', '/lots/' . $this->lots['ENDEL']->getId() . '/modifier');
    $this->client->submitForm('Enregistrer', ['date_retour_prevue' => '2099-07-10']);

    expect($this->em->getRepository(Emprunt::class)->findAll()[0]->getDateRetourPrevue()->format('Y-m-d'))->toBe('2099-07-10');
});

test('les pages du lot, de la campagne, de la boîte et le PDF s\'affichent', function () {
    sortir($this, 'ENDEL', [$this->boites['ENDEL']], '2099-06-30');
    $lot = $this->lots['ENDEL']->getId();

    foreach (["/lots/{$lot}", "/lots/{$lot}/pdf", '/campagnes', '/campagnes/' . $this->campagne->getId(), '/campagnes/' . $this->campagne->getId() . "/ajouter-soudure?lot={$lot}&systeme=RCP", '/campagnes/' . $this->campagne->getId() . '/lots/nouveau', '/boites/' . $this->boites['ONET']->getId()] as $url) {
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful($url);
    }
});

test('retour, restitution, affectation et suppression d\'un lot', function () {
    sortir($this, 'ENDEL', [$this->boites['ENDEL']], '2099-06-30');
    $lotUrl = '/lots/' . $this->lots['ENDEL']->getId();

    $this->client->request('GET', $lotUrl);
    $this->client->submitForm('Supprimer');
    expect($this->em->getRepository(Lot::class)->findAll())->toHaveCount(2);

    $this->client->request('GET', $lotUrl);
    $this->client->submitForm('Relancer maintenant');
    // La confirmation de sortie puis la demande de restitution.
    self::assertEmailCount(2);

    $crawler = $this->client->request('GET', $lotUrl);
    $form = $crawler->selectButton('Marquer les boîtes cochées retournées')->form();
    $values = $form->getPhpValues();
    $values['boites'] = [$this->boites['ENDEL']->getId()];
    $this->client->request('POST', $form->getUri(), $values);
    expect($this->em->find(Boite::class, $this->boites['ENDEL']->getId())->getStatut())->toBe(Boite::STATUT_DISPONIBLE)
        ->and($this->em->getRepository(Emprunt::class)->findAll()[0]->getDateRetourEffective())->not->toBeNull();

    $crawler = $this->client->request('GET', '/campagnes/' . $this->campagne->getId());
    $form = $crawler->selectButton('Affecter les soudures cochées')->form();
    $values = $form->getPhpValues();
    $soudureId = $this->campagne->getSoudures()->first()->getId();
    $values['soudures'] = [$soudureId];
    $values['lot_id'] = $this->lots['ONET']->getId();
    $this->client->request('POST', $form->getUri(), $values);
    expect($this->em->find(CampagneSoudure::class, $soudureId)->getLot()->getEntreprise())->toBe('ONET');

    $this->em->clear();
    $this->client->request('GET', $lotUrl);
    $this->client->submitForm('Supprimer');
    expect($this->em->getRepository(Lot::class)->findAll())->toHaveCount(1);
});

test('la recherche de soudures fonctionne sans lot de destination', function () {
    $this->client->request('GET', '/campagnes/' . $this->campagne->getId() . '/ajouter-soudure?lot=&systeme=RCP');

    self::assertResponseIsSuccessful();
});

test('les formulaires acceptent un choix « sans lot »', function () {
    $campagneUrl = '/campagnes/' . $this->campagne->getId();

    $crawler = $this->client->request('GET', $campagneUrl);
    $form = $crawler->selectButton('Affecter les soudures cochées')->form();
    $values = $form->getPhpValues();
    $values['soudures'] = [$this->campagne->getSoudures()->first()->getId()];
    $values['lot_id'] = '';
    $this->client->request('POST', $form->getUri(), $values);
    self::assertResponseRedirects($campagneUrl);

    $radiogramme = (new Radiogramme())->setSite('PEN')->setTranche(1)->setSysteme('RCP')->setRepere('R300')
        ->setTraversee('1')->setBoite('100')->setTitulaire('')->setIsIps(false)->setIsQs(false);
    $em = self::getContainer()->get(EntityManagerInterface::class);
    $em->persist($radiogramme);
    $em->flush();

    $crawler = $this->client->request('GET', $campagneUrl . '/ajouter-soudure?lot=&repere=R300');
    $this->client->submit($crawler->selectButton('Ajouter')->form());
    self::assertResponseRedirects();

    $crawler = $this->client->request('GET', '/boites/' . $this->boites['ONET']->getId());
    $this->client->submit($crawler->selectButton('Sortir la boîte')->form([
        'lot_id' => '',
        'emprunteur' => 'Agent',
        'date_retour_prevue' => '2099-07-01',
    ]));
    self::assertResponseRedirects();
    expect($this->em->getRepository(Emprunt::class)->findAll())->toHaveCount(1);

    $radiogrammes = $this->client->request('GET', '/radiogrammes?repere=R300');
    $form = $radiogrammes->selectButton('Ajouter la sélection au panier')->form();
    $values = $form->getPhpValues();
    $values['radiogrammes'] = [$radiogramme->getId()];
    $this->client->request('POST', $form->getUri(), $values);

    $crawler = $this->client->request('GET', $campagneUrl);
    $this->client->submit($crawler->selectButton('Ajouter à la campagne')->form(['lot_id' => '']));
    self::assertResponseRedirects($campagneUrl);
});

test('la page Relances liste les boîtes sorties et envoie la relance', function () {
    sortir($this, 'ENDEL', [$this->boites['ENDEL']], '2099-06-30');

    $this->client->request('GET', '/relances');
    self::assertSelectorTextContains('main', 'ENDEL');
    $this->client->submitForm('Relancer maintenant');
    self::assertResponseRedirects('/relances');
    // La confirmation de sortie puis la relance.
    self::assertEmailCount(2);
    $this->client->followRedirect();
    self::assertSelectorTextContains('main', 'Demande de restitution');
});

test('une boîte rendue se distingue d\'une boîte jamais sortie', function () {
    sortir($this, 'ENDEL', [$this->boites['ENDEL']], '2099-06-30');
    $url = '/lots/' . $this->lots['ENDEL']->getId();

    $crawler = $this->client->request('GET', $url);
    $form = $crawler->selectButton('Marquer les boîtes cochées retournées')->form();
    $values = $form->getPhpValues();
    $values['boites'] = [$this->boites['ENDEL']->getId()];
    $this->client->request('POST', $form->getUri(), $values);
    $this->em->clear();

    $this->client->request('GET', $url);
    self::assertSelectorTextContains('main', 'Rendue aux archives le');
    $this->client->request('GET', '/lots/' . $this->lots['ONET']->getId());
    self::assertSelectorTextContains('main', 'pas encore sortie');

    $this->client->request('POST', $form->getUri(), $values);
    $this->client->followRedirect();
    self::assertSelectorTextContains('.alert', 'Déjà aux archives : 100');
});

test('une campagne avec des boîtes sorties ne peut pas être supprimée', function () {
    sortir($this, 'ENDEL', [$this->boites['ENDEL']], '2099-06-30');

    $this->client->request('GET', '/campagnes/' . $this->campagne->getId());
    $this->client->submitForm('Supprimer');

    expect($this->em->getRepository(Campagne::class)->findAll())->toHaveCount(1)
        ->and($this->em->getRepository(Emprunt::class)->findAll()[0]->getLot())->not->toBeNull();
});

test('la page Relances montre aussi les lots sans boîte sortie', function () {
    $this->client->request('GET', '/relances');

    self::assertSelectorTextContains('main', 'ONET');
    self::assertSelectorTextContains('main', 'Aucune boîte sortie');
});

test('les lignes des boîtes sorties sont mises en couleur', function () {
    sortir($this, 'ENDEL', [$this->boites['ENDEL']], '2099-06-30');

    foreach (['/campagnes/' . $this->campagne->getId() => 1, '/lots/' . $this->lots['ENDEL']->getId() => 2, '/lots/' . $this->lots['ONET']->getId() => 0, '/boites' => 1] as $url => $lignes) {
        self::assertCount($lignes, $this->client->request('GET', $url)->filter('tr.row-sortie'), $url);
    }
});

test('une boîte demandée par plusieurs lots est signalée sur chaque ligne', function () {
    $radiogramme = (new Radiogramme())->setSite('PEN')->setTranche(1)->setSysteme('RCP')->setRepere('R101')
        ->setTraversee('1')->setBoite('100')->setTitulaire('')->setIsIps(false)->setIsQs(false);
    $soudure = (new CampagneSoudure())->setRadiogramme($radiogramme)->setLot($this->lots['ONET'])->setPosition(3);
    $this->campagne->addSoudure($soudure);
    $this->lots['ONET']->getSoudures()->add($soudure);
    $this->em->persist($radiogramme);
    $this->em->flush();

    $campagne = $this->client->request('GET', '/campagnes/' . $this->campagne->getId());
    self::assertCount(2, $campagne->filter('td .partage'));

    $lot = $this->client->request('GET', '/lots/' . $this->lots['ENDEL']->getId());
    self::assertSelectorTextContains('td .partage', 'ONET');
    self::assertCount(2, $lot->filter('td .partage'));
});

test('la fiche radiogramme mène à la fiche de sa boîte', function () {
    $radiogramme = $this->campagne->getSoudures()->first()->getRadiogramme();
    $this->client->request('GET', '/radiogrammes/' . $radiogramme->getId());
    $this->client->clickLink('Voir la boîte 100');

    self::assertSelectorTextContains('h1', 'Boîte 100');
});
