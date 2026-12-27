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

    $user = (new User())->setEmail('test@wikiradio.fr')->setPassword('x')->setRoles(['ROLE_SUPER_ADMIN']);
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
    expect(self::getMailerMessage(0)->getSubject())
        ->toBe('[WikiRadio] Sortie de 1 boîte(s) : ENDEL, campagne « PEN-1P2728 »');
});

test('les admins du site de la campagne sont en copie du mail de sortie', function () {
    $this->em->persist((new User())->setEmail('admin.pen@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PEN']));
    $this->em->persist((new User())->setEmail('admin.pal@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PAL']));
    $this->em->flush();

    sortir($this, 'ENDEL', [$this->boites['ENDEL']], '2099-06-30');

    self::assertEmailCount(1);
    $cc = array_map(static fn ($a): string => $a->getAddress(), self::getMailerMessage(0)->getCc());
    expect($cc)->toContain('admin.pen@wikiradio.fr')
        ->toContain('test@wikiradio.fr') // déclarant
        ->not->toContain('admin.pal@wikiradio.fr') // autre site
        ->not->toContain('endel@example.com'); // destinataire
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
    $form = $crawler->selectButton('Affecter au lot')->form();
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

test('les soudures cochées déclarent les sorties de leurs boîtes', function () {
    $campagneUrl = '/campagnes/' . $this->campagne->getId();
    $soudureEndel = $this->lots['ENDEL']->getSoudures()->first();

    $crawler = $this->client->request('GET', $campagneUrl);
    $form = $crawler->selectButton('Déclarer les sorties')->form();
    $values = $form->getPhpValues();
    $values['soudures'] = [$soudureEndel->getId()];
    // La date saisie est la date de sortie ; le retour prévu reprend la date limite du lot.
    $values['date'] = '2099-06-15';
    $this->client->request('POST', $form->getUri(), $values);
    self::assertResponseRedirects($campagneUrl);

    $emprunt = $this->em->getRepository(Emprunt::class)->findOneBy(['boite' => $this->boites['ENDEL']]);
    $this->em->clear();
    expect($emprunt)->not->toBeNull()
        ->and($emprunt->getLot()->getEntreprise())->toBe('ENDEL')
        ->and($emprunt->getEmprunteurEmail())->toBe('endel@example.com')
        ->and($emprunt->getDateSortie()->format('Y-m-d'))->toBe('2099-06-15')
        ->and($emprunt->getDateRetourPrevue()->format('Y-m-d'))->toBe('2099-06-30')
        ->and($this->em->find(Boite::class, $this->boites['ENDEL']->getId())->getStatut())->toBe(Boite::STATUT_SORTIE);

    // Un mail avec le PDF en pièce jointe part au responsable du lot.
    self::assertEmailCount(1);
    $email = self::getMailerMessage(0);
    expect($email->getTo()[0]->getAddress())->toBe('endel@example.com')
        ->and($email->getCc()[0]->getAddress())->toBe('test@wikiradio.fr')
        ->and($email->getAttachments())->toHaveCount(1)
        ->and($email->getAttachments()[0]->getContentType())->toBe('application/pdf')
        ->and($email->getHtmlBody())->toContain('1 boîte(s) de films radiographiques sur ');
});

test('les soudures cochées marquent les restitutions de leurs boîtes', function () {
    $campagneUrl = '/campagnes/' . $this->campagne->getId();
    $soudureEndel = $this->lots['ENDEL']->getSoudures()->first();
    sortir($this, 'ENDEL', [$this->boites['ENDEL']], '2099-06-30');

    $crawler = $this->client->request('GET', $campagneUrl);
    $form = $crawler->selectButton('Marquer restituées')->form();
    $values = $form->getPhpValues();
    $values['soudures'] = [$soudureEndel->getId()];
    $values['date'] = '2099-06-20';
    $this->client->request('POST', $form->getUri(), $values);
    self::assertResponseRedirects($campagneUrl);

    $this->em->clear();
    expect($this->em->find(Boite::class, $this->boites['ENDEL']->getId())->getStatut())->toBe(Boite::STATUT_DISPONIBLE)
        ->and($this->em->getRepository(Emprunt::class)->findAll()[0]->getDateRetourEffective()->format('Y-m-d'))->toBe('2099-06-20');
});

test('une boîte commune à plusieurs lots n\'est pas sortie depuis les soudures', function () {
    // Une soudure ONET vit dans la même boîte que celle d'ENDEL.
    $radiogramme = (new Radiogramme())->setSite('PEN')->setTranche(1)->setSysteme('RCP')->setRepere('R101')
        ->setTraversee('1')->setBoite('100')->setTitulaire('')->setIsIps(false)->setIsQs(false);
    $soudure = (new CampagneSoudure())->setRadiogramme($radiogramme)->setLot($this->lots['ONET'])->setPosition(3);
    $this->campagne->addSoudure($soudure);
    $this->lots['ONET']->getSoudures()->add($soudure);
    $this->em->persist($radiogramme);
    $this->em->flush();

    $campagneUrl = '/campagnes/' . $this->campagne->getId();
    $crawler = $this->client->request('GET', $campagneUrl);
    $form = $crawler->selectButton('Déclarer les sorties')->form();
    $values = $form->getPhpValues();
    $values['soudures'] = [
        $this->lots['ENDEL']->getSoudures()->first()->getId(),
        $soudure->getId(),
        $this->lots['ONET']->getSoudures()->first()->getId(),
    ];
    $this->client->request('POST', $form->getUri(), $values);

    $this->client->followRedirect();
    self::assertSelectorTextContains('.alert', 'commune');
    // La boîte 200 (ONET seul) est sortie, la commune 100 reste aux archives.
    $this->em->clear();
    expect($this->em->find(Boite::class, $this->boites['ONET']->getId())->getStatut())->toBe(Boite::STATUT_SORTIE)
        ->and($this->em->find(Boite::class, $this->boites['ENDEL']->getId())->getStatut())->toBe(Boite::STATUT_DISPONIBLE);
});

test('une soudure sans lot ne fait pas sortir sa boîte', function () {
    $radiogramme = (new Radiogramme())->setSite('PEN')->setTranche(1)->setSysteme('RCP')->setRepere('R555')
        ->setTraversee('1')->setBoite('200')->setTitulaire('')->setIsIps(false)->setIsQs(false);
    $soudure = (new CampagneSoudure())->setRadiogramme($radiogramme)->setPosition(3);
    $this->campagne->addSoudure($soudure);
    $this->em->persist($radiogramme);
    $this->em->flush();

    $campagneUrl = '/campagnes/' . $this->campagne->getId();
    $crawler = $this->client->request('GET', $campagneUrl);
    $form = $crawler->selectButton('Déclarer les sorties')->form();
    $values = $form->getPhpValues();
    $values['soudures'] = [$soudure->getId()];
    $this->client->request('POST', $form->getUri(), $values);

    $this->client->followRedirect();
    self::assertSelectorTextContains('.alert', 'sans lot');
    expect($this->em->getRepository(Emprunt::class)->findAll())->toBeEmpty();
});

test('la recherche de soudures fonctionne sans lot de destination', function () {
    $this->client->request('GET', '/campagnes/' . $this->campagne->getId() . '/ajouter-soudure?lot=&systeme=RCP');

    self::assertResponseIsSuccessful();
});

test('la recherche est paginée et les soudures cochées sont ajoutées en masse', function () {
    $libres = [];
    for ($i = 1; $i <= 55; ++$i) {
        $r = (new Radiogramme())->setSite('PEN')->setTranche(1)->setSysteme('RCP')
            ->setRepere("M{$i}")->setTraversee('1')->setBoite('300')->setTitulaire('')
            ->setIsIps(false)->setIsQs(false);
        $this->em->persist($r);
        $libres[] = $r;
    }
    $horsSite = (new Radiogramme())->setSite('PAL')->setTranche(1)->setSysteme('RCP')
        ->setRepere('PAL1')->setTraversee('1')->setBoite('400')->setTitulaire('')
        ->setIsIps(false)->setIsQs(false);
    $this->em->persist($horsSite);
    $this->em->flush();

    $url = '/campagnes/' . $this->campagne->getId() . '/ajouter-soudure?systeme=RCP';
    $crawler = $this->client->request('GET', $url);
    expect($crawler->filter('tbody tr')->count())->toBe(50)
        ->and($crawler->filter('.page-info')->text())->toContain('1 / 2');

    $crawler = $this->client->request('GET', $url . '&page=2');
    expect($crawler->filter('tbody tr')->count())->toBe(7);

    // Trois soudures cochées rejoignent le lot ENDEL ; le radiogramme
    // d'un autre site posté à la main est ignoré.
    $lot = $this->lots['ENDEL'];
    $crawler = $this->client->request('GET', $url . '&lot=' . $lot->getId());
    $form = $crawler->selectButton('Ajouter la sélection au lot ENDEL')->form();
    $values = $form->getPhpValues();
    $values['radiogrammes'] = [$libres[0]->getId(), $libres[1]->getId(), $libres[2]->getId(), $horsSite->getId()];
    $this->client->request('POST', $form->getUri(), $values);
    self::assertResponseRedirects();

    $this->em->clear();
    $campagne = $this->em->getRepository(Campagne::class)->find($this->campagne->getId());
    expect($campagne->getSoudures())->toHaveCount(5);
    $ajoutees = array_slice($campagne->getSoudures()->toArray(), 2);
    foreach ($ajoutees as $s) {
        expect($s->getLot()->getId())->toBe($lot->getId());
    }
});

test('les formulaires acceptent un choix « sans lot »', function () {
    $campagneUrl = '/campagnes/' . $this->campagne->getId();

    $crawler = $this->client->request('GET', $campagneUrl);
    $form = $crawler->selectButton('Affecter au lot')->form();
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
    $form = $crawler->selectButton('Ajouter la sélection à la campagne')->form();
    $values = $form->getPhpValues();
    $values['radiogrammes'] = [$radiogramme->getId()];
    $this->client->request('POST', $form->getUri(), $values);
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

test('un admin mono-site crée sa campagne avec le site verrouillé sur le sien', function () {
    $paul = (new User())->setEmail('paul@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PAL']);
    $this->em->persist($paul);
    $this->em->flush();
    $this->client->loginUser($paul);

    $crawler = $this->client->request('GET', '/campagnes/nouvelle');
    // Pas de liste déroulante : le site PAL est affiché verrouillé.
    expect($crawler->filter('select[name=site]')->count())->toBe(0)
        ->and($crawler->filter('input[name=site][type=hidden]')->attr('value'))->toBe('PAL')
        ->and($crawler->filter('input#site[disabled]')->attr('value'))->toBe('PAL');

    $this->client->submit($crawler->selectButton('Créer la campagne')->form(), ['nom' => 'PAL-1D2642']);

    $campagne = $this->em->getRepository(Campagne::class)->findOneBy(['nom' => 'PAL-1D2642']);
    expect($campagne)->not->toBeNull()
        ->and($campagne->getSite())->toBe('PAL')
        ->and($campagne->getCreatedBy()->getId())->toBe($paul->getId());
});

test('un admin multi-sites ne choisit que parmi ses sites', function () {
    $multi = (new User())->setEmail('multi@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PAL', 'GRA']);
    $this->em->persist($multi);
    $this->em->flush();
    $this->client->loginUser($multi);

    $crawler = $this->client->request('GET', '/campagnes/nouvelle');
    $options = $crawler->filter('select[name=site] option')->extract(['value']);
    expect($options)->toBe(['', 'PAL', 'GRA']); // pas de PEN (hors périmètre)

    // La soumission sur un site hors périmètre est refusée côté serveur.
    $token = $crawler->filter('input[name=_csrf_token]')->attr('value');
    $this->client->request('POST', '/campagnes/nouvelle', [
        '_csrf_token' => $token,
        'nom' => 'HORS-PERIMETRE',
        'site' => 'PEN',
    ]);
    expect($this->em->getRepository(Campagne::class)->findOneBy(['nom' => 'HORS-PERIMETRE']))->toBeNull();
});

test('le super admin saisit librement un site même sans radiogramme', function () {
    $crawler = $this->client->request('GET', '/campagnes/nouvelle');
    // Champ texte avec datalist des sites connus, pas de select ni de verrou.
    expect($crawler->filter('input[name=site][list=sites-connus]')->count())->toBe(1)
        ->and($crawler->filter('select[name=site]')->count())->toBe(0);

    $this->client->submit($crawler->selectButton('Créer la campagne')->form(), [
        'nom' => 'GRA-2D2832',
        'site' => 'GRA', // aucun radiogramme sur GRA dans ce jeu de test
    ]);

    $campagne = $this->em->getRepository(Campagne::class)->findOneBy(['nom' => 'GRA-2D2832']);
    expect($campagne)->not->toBeNull()->and($campagne->getSite())->toBe('GRA');
});
