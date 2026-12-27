<?php

declare(strict_types=1);

use App\Entity\Boite;
use App\Entity\Campagne;
use App\Entity\CampagneSoudure;
use App\Entity\Emprunt;
use App\Entity\Lot;
use App\Entity\Radiogramme;
use App\Entity\Relance;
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
    $this->damien = (new User())->setEmail('damien@horus.fr')->setPassword('x')
        ->setNom('Damien Delassus')
        ->setRoles(['ROLE_RESPONSABLE'])->setSites(['PEN', 'PAL']);
    $this->em->persist($this->admin);
    $this->em->persist($this->damien);

    $this->campagne = (new Campagne())->setNom('BEL-1D2642')->setSite('PEN')->setCreatedBy($this->admin)
        ->setDateDebut(new DateTimeImmutable('2099-06-07'))
        ->setDateFin(new DateTimeImmutable('2099-08-24'));
    $this->em->persist($this->campagne);

    $this->lotHorus = (new Lot())->setEntreprise('HORUS')
        ->setResponsableNom('Damien Delassus')->setResponsableEmail('damien@horus.fr')
        ->setDateRetourPrevue(new DateTimeImmutable('2099-07-19'));
    $this->lotAutre = (new Lot())->setEntreprise('ENDEL')
        ->setResponsableNom('Autre Resp')->setResponsableEmail('resp@endel.fr')
        ->setDateRetourPrevue(new DateTimeImmutable('2099-07-19'));
    $this->lotVide = (new Lot())->setEntreprise('ONET')
        ->setDateRetourPrevue(new DateTimeImmutable('2099-07-19'));
    $this->campagne->addLot($this->lotHorus);
    $this->campagne->addLot($this->lotAutre);
    $this->campagne->addLot($this->lotVide);

    $this->radioLot = radiogramme('R100', 'PEN', '100');
    $this->radioLibre = radiogramme('R300', 'PEN', '100');
    $this->radioPal = radiogramme('R400', 'PAL', '400');
    foreach ([$this->radioLot, $this->radioLibre, $this->radioPal] as $radiogramme) {
        $this->em->persist($radiogramme);
    }

    $soudure = (new CampagneSoudure())->setRadiogramme($this->radioLot)->setLot($this->lotHorus)->setPosition(1);
    $this->campagne->addSoudure($soudure);
    $this->lotHorus->getSoudures()->add($soudure);
    $this->soudureHorus = $soudure;

    $soudureAutre = (new CampagneSoudure())->setRadiogramme(radiogramme('R200', 'PEN', '200'))
        ->setLot($this->lotAutre)->setPosition(2);
    $this->em->persist($soudureAutre->getRadiogramme());
    $this->campagne->addSoudure($soudureAutre);
    $this->lotAutre->getSoudures()->add($soudureAutre);
    $this->soudureAutre = $soudureAutre;

    $this->boite = (new Boite())->setSite('PEN')->setNumero('100');
    $this->em->persist($this->boite);
    $this->em->persist((new Boite())->setSite('PAL')->setNumero('400'));
    $this->em->flush();
});

function radiogramme(string $repere, string $site, string $boite): Radiogramme
{
    return (new Radiogramme())->setSite($site)->setTranche(1)->setSysteme('RCP')
        ->setRepere($repere)->setTraversee('1')->setBoite($boite)->setTitulaire('')
        ->setIsIps(false)->setIsQs(false);
}

function auPanier(object $test, Radiogramme $radiogramme): void
{
    $crawler = $test->client->request('GET', '/radiogrammes?repere=' . $radiogramme->getRepere());
    $form = $crawler->selectButton('Ajouter la sélection au panier')->form();
    $values = $form->getPhpValues();
    $values['radiogrammes'] = [$radiogramme->getId()];
    $test->client->request('POST', $form->getUri(), $values);
}

test('le responsable envoie son panier vers son lot', function () {
    $this->client->loginUser($this->damien);
    auPanier($this, $this->radioLibre);

    $crawler = $this->client->request('GET', '/panier');
    self::assertSelectorTextContains('main', 'Ajouter à mon lot');
    expect($crawler->filter('form[action$="/vers-lot"] option')->count())->toBe(1);
    expect($crawler->filter('form[action$="/vers-lot"]')->text())->toContain('HORUS')
        ->and($crawler->filter('form[action$="/vers-lot"]')->text())->not->toContain('ENDEL');
    expect($crawler->selectLink('Créer une campagne avec ce panier')->count())->toBe(0);

    $this->client->submit($crawler->selectButton('Ajouter à mon lot')->form());
    self::assertResponseRedirects('/lots/' . $this->lotHorus->getId());

    $this->em->clear();
    $soudure = $this->em->getRepository(CampagneSoudure::class)->findOneBy(['radiogramme' => $this->radioLibre->getId()]);
    expect($soudure)->not->toBeNull()
        ->and($soudure->getLot()->getEntreprise())->toBe('HORUS');
});

test('un radiogramme d\'un autre site n\'est pas rattaché au lot', function () {
    $this->client->loginUser($this->damien);
    auPanier($this, $this->radioLibre);
    auPanier($this, $this->radioPal);

    $crawler = $this->client->request('GET', '/panier');
    $this->client->submit($crawler->selectButton('Ajouter à mon lot')->form());

    $this->em->clear();
    expect($this->em->getRepository(CampagneSoudure::class)->findBy(['radiogramme' => $this->radioPal->getId()]))->toBeEmpty();
    expect($this->em->getRepository(CampagneSoudure::class)->findOneBy(['radiogramme' => $this->radioLibre->getId()]))->not->toBeNull();
});

test('le responsable ne peut pas viser le lot d\'un autre', function () {
    $this->client->loginUser($this->damien);
    auPanier($this, $this->radioLibre);

    $crawler = $this->client->request('GET', '/panier');
    $token = $crawler->filter('form[action$="/vers-lot"] input[name=_csrf_token]')->attr('value');
    $this->client->request('POST', '/panier/vers-lot', [
        '_csrf_token' => $token,
        'lot_id' => $this->lotAutre->getId(),
    ]);

    expect($this->client->getResponse()->getStatusCode())->toBe(403);
});

test('le responsable retire une soudure de son lot, pas de celui d\'un autre', function () {
    $this->client->loginUser($this->damien);

    $crawler = $this->client->request('GET', '/lots/' . $this->lotHorus->getId());
    self::assertSelectorTextContains('main', 'Damien Delassus');
    $this->client->submit($crawler->selectButton('Retirer')->form());

    $this->em->clear();
    expect($this->em->find(CampagneSoudure::class, $this->soudureHorus->getId())->getLot())->toBeNull();

    // Le jeton lot_retirer_soudure est le même pour tous les lots : celui de
    // la page de Damien reste valide pour tenter un retrait hors de son lot.
    $token = $crawler->filter('form[action*="/retirer"] input[name=_csrf_token]')->attr('value');
    $this->client->request('POST', '/lots/' . $this->lotAutre->getId() . '/soudures/' . $this->soudureAutre->getId() . '/retirer', [
        '_csrf_token' => $token,
    ]);
    expect($this->client->getResponse()->getStatusCode())->toBe(403);
    expect($this->em->find(CampagneSoudure::class, $this->soudureAutre->getId())->getLot())->not->toBeNull();
});

test('le responsable ne crée ni campagne ni lot et ne sort pas de boîte', function () {
    $this->client->loginUser($this->damien);

    foreach ([
        '/campagnes/nouvelle',
        '/campagnes/' . $this->campagne->getId() . '/lots/nouveau',
        '/campagnes/' . $this->campagne->getId() . '/modifier',
        '/campagnes/' . $this->campagne->getId() . '/ajouter-soudure',
        '/lots/' . $this->lotHorus->getId() . '/modifier',
    ] as $url) {
        $this->client->request('GET', $url);
        expect($this->client->getResponse()->getStatusCode())->toBe(403, $url);
    }

    foreach ([
        '/boites/' . $this->boite->getId() . '/sortir',
        '/boites/' . $this->boite->getId() . '/retourner',
        '/lots/' . $this->lotAutre->getId() . '/sortir-boites',
        '/relances/lots/' . $this->lotHorus->getId(),
        '/campagnes/' . $this->campagne->getId() . '/soudures/sortir',
        '/campagnes/' . $this->campagne->getId() . '/soudures/restituer',
    ] as $url) {
        $this->client->request('POST', $url);
        expect($this->client->getResponse()->getStatusCode())->toBe(403, $url);
    }
});

test('la fiche boîte d\'un responsable ne propose pas le formulaire de sortie', function () {
    $this->client->loginUser($this->damien);
    $this->client->request('GET', '/boites/' . $this->boite->getId());

    self::assertSelectorNotExists('form[action$="/sortir"]');
    self::assertSelectorTextContains('main', 'réservée aux admins de site');
});

test('la sortie de boîte liste tous les lots du site et reprend leurs données', function () {
    $this->client->loginUser($this->admin);

    $crawler = $this->client->request('GET', '/boites/' . $this->boite->getId());
    $options = $crawler->filter('#lot_id option');
    // Les trois lots du site sont proposés, même celui sans soudure dans la boîte.
    expect($options->count())->toBe(4); // Aucun + HORUS + ENDEL + ONET
    $horus = $crawler->filter('#lot_id option[value="' . $this->lotHorus->getId() . '"]');
    expect($horus->attr('data-emprunteur'))->toBe('Damien Delassus')
        ->and($horus->attr('data-entreprise'))->toBe('HORUS')
        ->and($horus->attr('data-emprunteur_email'))->toBe('damien@horus.fr')
        ->and($horus->attr('data-date_retour_prevue'))->toBe('2099-07-19');

    $form = $crawler->selectButton('Sortir la boîte')->form();
    $this->client->submit($form, ['lot_id' => $this->lotHorus->getId()]);

    $emprunt = $this->em->getRepository(Emprunt::class)->findOneBy(['boite' => $this->boite]);
    expect($emprunt)->not->toBeNull()
        ->and($emprunt->getEmprunteur())->toBe('Damien Delassus')
        ->and($emprunt->getEntreprise())->toBe('HORUS')
        ->and($emprunt->getEmprunteurEmail())->toBe('damien@horus.fr')
        ->and($emprunt->getDateRetourPrevue()->format('Y-m-d'))->toBe('2099-07-19');
});

test('le responsable ne voit que les relances qui lui sont destinées', function () {
    $boiteEndel = (new Boite())->setSite('PEN')->setNumero('200');
    $this->em->persist($boiteEndel);

    $empruntHorus = (new Emprunt())->setBoite($this->boite)->setCampagne($this->campagne)->setLot($this->lotHorus)
        ->setEmprunteur('Damien Delassus')->setEntreprise('HORUS')->setEmprunteurEmail('damien@horus.fr')
        ->setDateRetourPrevue(new DateTimeImmutable('2099-07-19'));
    $empruntEndel = (new Emprunt())->setBoite($boiteEndel)->setCampagne($this->campagne)->setLot($this->lotAutre)
        ->setEmprunteur('Autre Resp')->setEntreprise('ENDEL')->setEmprunteurEmail('resp@endel.fr')
        ->setDateRetourPrevue(new DateTimeImmutable('2099-07-19'));
    $this->boite->setStatut(Boite::STATUT_SORTIE);
    $boiteEndel->setStatut(Boite::STATUT_SORTIE);
    $this->em->persist($empruntHorus);
    $this->em->persist($empruntEndel);

    $this->em->persist((new Relance(new DateTimeImmutable('2099-07-19'), 'rappel', 'Demande HORUS', 'damien@horus.fr', false))
        ->setLot($this->lotHorus)->setEmprunt($empruntHorus));
    $this->em->persist((new Relance(new DateTimeImmutable('2099-07-19'), 'rappel', 'Demande ENDEL', 'resp@endel.fr', false))
        ->setLot($this->lotAutre)->setEmprunt($empruntEndel));
    $this->em->flush();

    $this->client->loginUser($this->damien);
    $crawler = $this->client->request('GET', '/relances');

    // Suivi : son lot seulement, aucun bouton d'action.
    expect($crawler->filter('tbody')->text())->toContain('HORUS')
        ->and($crawler->filter('tbody')->text())->not->toContain('ENDEL')
        ->and($crawler->filter('tbody')->text())->not->toContain('ONET');
    expect($crawler->selectButton('Relancer maintenant')->count())->toBe(0);

    // Historique : uniquement les relances qui lui ont été envoyées.
    expect($crawler->filter('main')->text())->toContain('Demande HORUS')
        ->and($crawler->filter('main')->text())->not->toContain('Demande ENDEL');
});

test('un admin de site crée un compte responsable, jamais un compte admin', function () {
    $siteAdmin = (new User())->setEmail('admin.pen@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PEN']);
    $this->em->persist($siteAdmin);
    $this->em->flush();

    $this->client->loginUser($siteAdmin);
    $crawler = $this->client->request('GET', '/acces');
    $roles = array_map(
        static fn (\DOMElement $input): string => $input->getAttribute('value'),
        iterator_to_array($crawler->filter('input[name="role"]'))
    );
    expect($roles)->toBe(['', 'ROLE_RESPONSABLE']);

    $token = $crawler->filter('form[action$="/nouveau"] input[name=_csrf_token]')->attr('value');
    $this->client->request('POST', '/acces/nouveau', [
        '_csrf_token' => $token,
        'email' => 'resp.cgt@example.com',
        'password' => 'MotDePasse1',
        'role' => 'ROLE_RESPONSABLE',
        'sites' => ['PEN'],
    ]);

    $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'resp.cgt@example.com']);
    expect($user->getRoles())->toContain('ROLE_RESPONSABLE')
        ->and($user->getSites())->toBe(['PEN']);
});

test('le super admin attribue aussi le rôle responsable', function () {
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/acces');
    $token = $crawler->filter('form[action$="/nouveau"] input[name=_csrf_token]')->attr('value');

    $this->client->request('POST', '/acces/nouveau', [
        '_csrf_token' => $token,
        'email' => 'resp2@example.com',
        'password' => 'MotDePasse1',
        'role' => 'ROLE_RESPONSABLE',
        'sites' => ['PEN'],
    ]);

    $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'resp2@example.com']);
    expect($user->getRoles())->toContain('ROLE_RESPONSABLE');
});

function empruntEnCours(object $test, Lot $lot): Emprunt
{
    $emprunt = (new Emprunt())
        ->setBoite($test->boite)
        ->setLot($lot)
        ->setCampagne($test->campagne)
        ->setEmprunteur($lot->getResponsableNom())
        ->setEntreprise($lot->getEntreprise())
        ->setEmprunteurEmail($lot->getResponsableEmail())
        ->setDateRetourPrevue($lot->getDateRetourPrevue());
    $test->boite->setStatut(Boite::STATUT_SORTIE);
    // Le même EM sert à la requête HTTP : alimenter la collection inverse.
    $test->boite->getEmprunts()->add($emprunt);
    $test->em->persist($emprunt);
    $test->em->flush();

    return $emprunt;
}

test('le responsable marque retournée la boîte de son lot', function () {
    empruntEnCours($this, $this->lotHorus);
    $this->client->loginUser($this->damien);

    $crawler = $this->client->request('GET', '/boites/' . $this->boite->getId());
    $this->client->submit($crawler->selectButton('Marquer comme retournée')->form(['date' => '2099-06-20']));
    self::assertResponseRedirects('/boites/' . $this->boite->getId());

    $this->em->clear();
    expect($this->em->find(Boite::class, $this->boite->getId())->getStatut())->toBe(Boite::STATUT_DISPONIBLE)
        ->and($this->em->getRepository(Emprunt::class)->findAll()[0]->getDateRetourEffective()->format('Y-m-d'))->toBe('2099-06-20');
});

test('le responsable ne marque pas retournée la boîte d\'un autre lot', function () {
    empruntEnCours($this, $this->lotAutre);
    $this->client->loginUser($this->damien);

    $crawler = $this->client->request('GET', '/boites/' . $this->boite->getId());
    expect($crawler->selectButton('Marquer comme retournée')->count())->toBe(0);
});

test('l\'utilisateur simple ne voit ni n\'effectue le retour d\'une boîte', function () {
    empruntEnCours($this, $this->lotHorus);
    $pascal = (new User())->setEmail('pascal@test.fr')->setPassword('x')
        ->setRoles(['ROLE_USER'])->setSites(['PEN']);
    $this->em->persist($pascal);
    $this->em->flush();
    $this->client->loginUser($pascal);

    $crawler = $this->client->request('GET', '/boites/' . $this->boite->getId());
    expect($crawler->selectButton('Marquer comme retournée')->count())->toBe(0);

    $this->client->request('POST', '/boites/' . $this->boite->getId() . '/retourner');
    expect($this->client->getResponse()->getStatusCode())->toBe(403);
});

test('le responsable marque les retours depuis sa fiche lot', function () {
    empruntEnCours($this, $this->lotHorus);
    $this->client->loginUser($this->damien);

    $crawler = $this->client->request('GET', '/lots/' . $this->lotHorus->getId());

    $form = $crawler->selectButton('Marquer les boîtes cochées retournées')->form();
    $values = $form->getPhpValues();
    $values['boites'] = [$this->boite->getId()];
    $this->client->request('POST', $form->getUri(), $values);
    self::assertResponseRedirects('/lots/' . $this->lotHorus->getId());

    $this->em->clear();
    expect($this->em->find(Boite::class, $this->boite->getId())->getStatut())->toBe(Boite::STATUT_DISPONIBLE);
});

test('le responsable déclare lui-même la sortie des boîtes de son lot', function () {
    $this->client->loginUser($this->damien);

    $crawler = $this->client->request('GET', '/lots/' . $this->lotHorus->getId());
    expect($crawler->selectButton('Sortir les boîtes cochées')->count())->toBe(1);

    $form = $crawler->selectButton('Sortir les boîtes cochées')->form();
    $values = $form->getPhpValues();
    $values['boites'] = [$this->boite->getId()];
    $values['date'] = '2099-06-15';
    $this->client->request('POST', $form->getUri(), $values);
    self::assertResponseRedirects('/lots/' . $this->lotHorus->getId());

    $this->em->clear();
    $boite = $this->em->find(Boite::class, $this->boite->getId());
    expect($boite->getStatut())->toBe(Boite::STATUT_SORTIE);

    $emprunts = $this->em->getRepository(Emprunt::class)->findAll();
    expect($emprunts)->toHaveCount(1)
        ->and($emprunts[0]->getLot()->getEntreprise())->toBe('HORUS')
        ->and($emprunts[0]->getDateSortie()->format('Y-m-d'))->toBe('2099-06-15')
        // Sans saisie, le retour prévu est la date limite du lot.
        ->and($emprunts[0]->getDateRetourPrevue()->format('Y-m-d'))->toBe('2099-07-19');
    self::assertEmailCount(1);

    // Le suivi nomme le déclarant de la sortie.
    $this->client->request('GET', '/lots/' . $this->lotHorus->getId());
    self::assertSelectorTextContains('main', 'Sortie le 15/06/2099 par Damien Delassus');
});

test('le compte lié au lot fait foi même si l\'e-mail du lot change', function () {
    $this->lotHorus->setResponsable($this->damien);
    // L'e-mail saisi sur le lot pointe vers un autre contact : la FK reste la référence.
    $this->lotHorus->setResponsableEmail('contact@horus.fr');
    $this->em->flush();
    $this->em->clear();

    $lot = $this->em->find(Lot::class, $this->lotHorus->getId());
    $damien = $this->em->find(User::class, $this->damien->getId());
    expect($damien->gereLot($lot))->toBeTrue();

    // Un responsable dont l'e-mail correspond au champ texte ne gère pas le lot.
    $autre = (new User())->setEmail('contact@horus.fr')->setPassword('x')
        ->setRoles(['ROLE_RESPONSABLE'])->setSites(['PEN']);
    expect($autre->gereLot($lot))->toBeFalse();
});

test('la création d\'un compte responsable rattache les lots portant son e-mail', function () {
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/acces');
    $token = $crawler->filter('form[action$="/nouveau"] input[name=_csrf_token]')->attr('value');
    $this->client->request('POST', '/acces/nouveau', [
        '_csrf_token' => $token,
        'email' => 'resp@endel.fr',
        'password' => 'MotDePasse1',
        'role' => 'ROLE_RESPONSABLE',
        'sites' => ['PEN'],
    ]);

    $this->em->clear();
    $lot = $this->em->find(Lot::class, $this->lotAutre->getId());
    expect($lot->getResponsable())->not->toBeNull()
        ->and($lot->getResponsable()->getEmail())->toBe('resp@endel.fr')
        ->and($lot->getResponsable()->gereLot($lot))->toBeTrue();
});

test('l\'édition du lot rattache le compte dont l\'e-mail est saisi', function () {
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/lots/' . $this->lotVide->getId() . '/modifier');
    $form = $crawler->selectButton('Enregistrer')->form();
    $this->client->submit($form, [
        'entreprise' => 'ONET',
        'responsable_nom' => 'Damien Delassus',
        'responsable_email' => 'damien@horus.fr',
        'date_retour_prevue' => '2099-07-19',
    ]);

    $this->em->clear();
    $lot = $this->em->find(Lot::class, $this->lotVide->getId());
    expect($lot->getResponsable())->not->toBeNull()
        ->and($lot->getResponsable()->getEmail())->toBe('damien@horus.fr');

    // La fiche lot signale le compte lié.
    $this->client->request('GET', '/lots/' . $this->lotVide->getId());
    self::assertSelectorTextContains('main', 'Compte lié : Damien Delassus');
});

test('le responsable voit les campagnes et lots de son compte hors de ses sites', function () {
    // Damien n'a que PEN dans son périmètre, mais un lot lié à son compte sur PAL.
    $this->damien->setSites(['PEN']);
    $this->campagne->setStatut(Campagne::STATUT_EN_COURS);
    $campagnePal = (new Campagne())->setNom('PAL-9X9999')->setSite('PAL')->setCreatedBy($this->admin)
        ->setStatut(Campagne::STATUT_EN_COURS)
        ->setDateDebut(new DateTimeImmutable('2099-05-01'))->setDateFin(new DateTimeImmutable('2099-08-31'));
    $lotPal = (new Lot())->setEntreprise('HORUS')
        ->setResponsableNom('Damien Delassus')->setResponsableEmail('damien@horus.fr')
        ->setResponsable($this->damien)
        ->setDateRetourPrevue(new DateTimeImmutable('2099-07-19'));
    $campagnePal->addLot($lotPal);
    // Une campagne PAL sans lot de Damien : doit rester invisible.
    $autrePal = (new Campagne())->setNom('PAL-AUTRE-000')->setSite('PAL')->setCreatedBy($this->admin);
    // Une boîte PAL détenue par son lot, et une boîte PAL sans lien avec lui.
    $boitePal = (new Boite())->setSite('PAL')->setNumero('555')->setStatut(Boite::STATUT_SORTIE);
    $empruntPal = (new Emprunt())->setBoite($boitePal)->setCampagne($campagnePal)->setLot($lotPal)
        ->setEmprunteur('Damien Delassus')->setEntreprise('HORUS')->setEmprunteurEmail('damien@horus.fr')
        ->setDateRetourPrevue(new DateTimeImmutable('2099-07-19'));
    $boitePal->getEmprunts()->add($empruntPal);
    $boiteLibre = (new Boite())->setSite('PAL')->setNumero('777');
    foreach ([$campagnePal, $lotPal, $autrePal, $boitePal, $empruntPal, $boiteLibre] as $e) {
        $this->em->persist($e);
    }
    $this->em->flush();

    $this->client->loginUser($this->damien);

    // Liste des campagnes : la sienne apparaît, l'autre PAL non.
    $this->client->request('GET', '/campagnes');
    self::assertSelectorTextContains('main', 'PAL-9X9999');
    self::assertSelectorTextNotContains('main', 'PAL-AUTRE-000');

    // La campagne et sa fiche lot s'ouvrent.
    $this->client->request('GET', '/campagnes/' . $campagnePal->getId());
    expect($this->client->getResponse()->getStatusCode())->toBe(200);
    $this->client->request('GET', '/lots/' . $lotPal->getId());
    expect($this->client->getResponse()->getStatusCode())->toBe(200);

    // La boîte PAL détenue par son lot est consultable et le retour possible.
    $crawler = $this->client->request('GET', '/boites/' . $boitePal->getId());
    expect($this->client->getResponse()->getStatusCode())->toBe(200);
    $this->client->submit($crawler->selectButton('Marquer comme retournée')->form(['date' => '2099-06-20']));
    $this->em->clear();
    expect($this->em->find(Boite::class, $boitePal->getId())->getStatut())->toBe(Boite::STATUT_DISPONIBLE);

    // Une boîte PAL sans lien avec ses lots reste interdite.
    $this->client->request('GET', '/boites/' . $boiteLibre->getId());
    expect($this->client->getResponse()->getStatusCode())->toBe(403);

    // Tableau de bord : 2 campagnes en cours, sa boîte PAL dans les emprunts.
    $crawler = $this->client->request('GET', '/');
    $cartes = implode('|', array_map('trim', $crawler->filter('.stat-card')->extract(['_text'])));
    expect($cartes)->toMatch('/2\s*Campagnes actives/')
        ->and($crawler->filter('main')->text())->toContain('555'); // boîte PAL
});

test('l\'affectation d\'un lot rattache le site de la campagne au périmètre du responsable', function () {
    $this->damien->setSites(['PEN']);
    $campagnePal = (new Campagne())->setNom('PAL-SITE')->setSite('PAL')->setCreatedBy($this->admin)
        ->setDateDebut(new DateTimeImmutable('2099-05-01'))->setDateFin(new DateTimeImmutable('2099-08-31'));
    $lotPal = (new Lot())->setEntreprise('HORUS')->setDateRetourPrevue(new DateTimeImmutable('2099-07-19'));
    $campagnePal->addLot($lotPal);
    $this->em->persist($campagnePal);
    $this->em->persist($lotPal);
    $this->em->flush();

    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/lots/' . $lotPal->getId() . '/modifier');
    $this->client->submit($crawler->selectButton('Enregistrer')->form(), [
        'entreprise' => 'HORUS',
        'responsable_email' => 'damien@horus.fr',
        'date_retour_prevue' => '2099-07-19',
    ]);

    $this->em->clear();
    $damien = $this->em->find(User::class, $this->damien->getId());
    expect($damien->getSites())->toContain('PAL');
    // Sans e-mail de compte correspondant, le périmètre ne bouge pas.
    expect($this->em->find(Lot::class, $lotPal->getId())->getResponsable()->getId())->toBe($damien->getId());
});

test('le formulaire de lot liste les sociétés et leurs responsables connus', function () {
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/campagnes/' . $this->campagne->getId() . '/lots/nouveau');

    // L'entreprise propose les sociétés déjà saisies + la création.
    $entreprises = $crawler->filter('select#entreprise_select option')->extract(['value']);
    expect($entreprises)->toContain('HORUS')->toContain('ENDEL')->toContain('ONET')
        ->toContain('__nouvelle__');

    // Les responsables connus par société et les comptes partent au JS.
    $data = json_decode($crawler->filter('script#responsables-data')->text(), true);
    expect($data['parEntreprise']['HORUS'])->toHaveCount(1);
    expect($data['parEntreprise']['HORUS'][0]['email'])->toBe('damien@horus.fr');
    expect($data['parEntreprise']['ENDEL'][0]['email'])->toBe('resp@endel.fr');
    expect($data['parEntreprise']['ONET'] ?? [])->toBe([]);
    // Damien a un compte responsable ; l'admin n'est pas proposé.
    expect(array_column($data['comptes'], 'email'))->toBe(['damien@horus.fr']);
});

test('le choix d\'un compte responsable lie le lot à son compte', function () {
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/campagnes/' . $this->campagne->getId() . '/lots/nouveau');
    $form = $crawler->selectButton('Enregistrer')->form();
    $this->client->submit($form, [
        'entreprise' => 'SOTIC',
        'responsable_compte' => (string) $this->damien->getId(),
        'responsable_nom' => '', 'responsable_email' => '',
        'date_retour_prevue' => '2099-07-19',
    ]);

    $this->em->clear();
    $lot = $this->em->getRepository(Lot::class)->findOneBy(['entreprise' => 'SOTIC']);
    expect($lot)->not->toBeNull()
        ->and($lot->getResponsable()?->getId())->toBe($this->damien->getId())
        ->and($lot->getResponsableNom())->toBe('Damien Delassus');
});

test('un identifiant de compte non responsable est ignoré', function () {
    $this->client->loginUser($this->admin);
    $crawler = $this->client->request('GET', '/campagnes/' . $this->campagne->getId() . '/lots/nouveau');
    $form = $crawler->selectButton('Enregistrer')->form();
    $this->client->submit($form, [
        'entreprise' => 'SGS',
        'responsable_compte' => (string) $this->admin->getId(),
        'responsable_nom' => 'Raphaël Jean', 'responsable_email' => 'r.jean@sgs.fr',
        'date_retour_prevue' => '2099-07-19',
    ]);

    $this->em->clear();
    $lot = $this->em->getRepository(Lot::class)->findOneBy(['entreprise' => 'SGS']);
    expect($lot)->not->toBeNull()
        ->and($lot->getResponsable())->toBeNull()
        ->and($lot->getResponsableEmail())->toBe('r.jean@sgs.fr');
});
