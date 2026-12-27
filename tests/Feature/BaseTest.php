<?php

declare(strict_types=1);

use App\Entity\Boite;
use App\Entity\Campagne;
use App\Entity\CampagneSoudure;
use App\Entity\Emprunt;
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

    $this->superAdmin = (new User())->setEmail('sa@wikiradio.fr')->setPassword('x')->setRoles(['ROLE_SUPER_ADMIN']);
    $this->adminPen = (new User())->setEmail('admin.pen@wikiradio.fr')->setPassword('x')
        ->setRoles(['ROLE_ADMIN'])->setSites(['PEN']);
    $this->em->persist($this->superAdmin);
    $this->em->persist($this->adminPen);

    // Un site TST complet à purger : radiogramme, boîte, campagne, lot,
    // soudure rattachée, emprunt en cours, observation.
    $this->radio = (new Radiogramme())->setSite('TST')->setTranche(1)->setSysteme('RCP')
        ->setRepere('R1')->setTraversee('1')->setBoite('B1')->setTitulaire('')->setIsIps(false)->setIsQs(false);
    $this->boite = (new Boite())->setSite('TST')->setNumero('B1')->setStatut(Boite::STATUT_SORTIE);
    $this->campagne = (new Campagne())->setNom('TST-1')->setSite('TST')->setCreatedBy($this->adminPen)
        ->setDateDebut(new DateTimeImmutable('2099-06-07'))->setDateFin(new DateTimeImmutable('2099-08-24'));
    $this->lot = (new Lot())->setEntreprise('ACME')->setResponsableEmail('acme@example.com')
        ->setResponsable($this->adminPen)->setDateRetourPrevue(new DateTimeImmutable('2099-06-30'));
    $this->campagne->addLot($this->lot);
    $soudure = (new CampagneSoudure())->setRadiogramme($this->radio)->setLot($this->lot)->setPosition(1);
    $this->campagne->addSoudure($soudure);
    $this->emprunt = (new Emprunt())->setBoite($this->boite)->setCampagne($this->campagne)->setLot($this->lot)
        ->setEmprunteur('Jean')->setEmprunteurEmail('j@x.fr')->setCreatedBy($this->adminPen)
        ->setDateRetourPrevue(new DateTimeImmutable('2099-06-30'));
    $this->observation = (new Observation())->setBoite($this->boite)->setAuteur($this->adminPen)->setTexte('Boîte abîmée');
    $this->em->persist($this->radio);
    $this->em->persist($this->boite);
    $this->em->persist($this->campagne);
    $this->em->persist($this->emprunt);
    $this->em->persist($this->observation);

    // Une boîte PEN hors périmètre de la purge, pour vérifier qu'elle survit.
    $this->radioPen = (new Radiogramme())->setSite('PEN')->setTranche(1)->setSysteme('RCP')
        ->setRepere('R2')->setTraversee('1')->setBoite('B2')->setTitulaire('')->setIsIps(false)->setIsQs(false);
    $this->boitePen = (new Boite())->setSite('PEN')->setNumero('B2');
    $this->em->persist($this->radioPen);
    $this->em->persist($this->boitePen);
    $this->em->flush();
});

function compteLignes(EntityManagerInterface $em, string $table, string $where = '1 = 1'): int
{
    return (int) $em->getConnection()->fetchOne("SELECT COUNT(*) FROM {$table} WHERE {$where}");
}

it('est réservé au super administrateur', function () {
    $this->client->request('GET', '/administration/base');
    expect($this->client->getResponse()->getStatusCode())->toBe(302);

    $this->client->loginUser($this->adminPen);
    $this->client->request('GET', '/administration/base');
    expect($this->client->getResponse()->getStatusCode())->toBe(403);

    $this->client->request('POST', '/administration/base/apercu', [
        'action' => 'site', 'site' => 'TST',
    ]);
    expect($this->client->getResponse()->getStatusCode())->toBe(403);
});

// Tous les formulaires de la page portent le jeton « base » ;
// le jeton « base_executer » n'apparaît que dans l'aperçu.
function token($crawler): string
{
    return $crawler->filter('input[name=_csrf_token]')->first()->attr('value');
}

it('affiche l\'aperçu des suppressions avant d\'exécuter', function () {
    $this->client->loginUser($this->superAdmin);
    $token = token($this->client->request('GET', '/administration/base'));

    $crawler = $this->client->request('POST', '/administration/base/apercu', [
        '_csrf_token' => $token, 'action' => 'site', 'site' => 'TST',
    ]);

    expect($this->client->getResponse()->isSuccessful())->toBeTrue();
    $texte = $crawler->filter('body')->text();
    expect($texte)->toContain('Purger tout un site');
    expect($texte)->toContain('Radiogrammes');
    expect($texte)->toContain('Confirmer la purge');
    // Rien n'est encore supprimé.
    expect(compteLignes($this->em, 'radiogrammes', "site = 'TST'"))->toBe(1);
});

it('purge un site sans toucher aux autres', function () {
    $this->client->loginUser($this->superAdmin);
    $crawler = $this->client->request('POST', '/administration/base/apercu', [
        '_csrf_token' => token($this->client->request('GET', '/administration/base')),
        'action' => 'site', 'site' => 'TST',
    ]);
    $this->client->request('POST', '/administration/base/executer', [
        '_csrf_token' => token($crawler), 'action' => 'site', 'site' => 'TST',
    ]);

    expect($this->client->getResponse()->isRedirection())->toBeTrue();

    expect(compteLignes($this->em, 'radiogrammes', "site = 'TST'"))->toBe(0);
    expect(compteLignes($this->em, 'boites', "site = 'TST'"))->toBe(0);
    expect(compteLignes($this->em, 'campagnes'))->toBe(0);
    expect(compteLignes($this->em, 'lots'))->toBe(0);
    expect(compteLignes($this->em, 'campagnes_soudures'))->toBe(0);
    expect(compteLignes($this->em, 'emprunts'))->toBe(0);
    expect(compteLignes($this->em, 'observations'))->toBe(0);

    // Le site PEN et les comptes sont intacts.
    expect(compteLignes($this->em, 'radiogrammes', "site = 'PEN'"))->toBe(1);
    expect(compteLignes($this->em, 'boites', "site = 'PEN'"))->toBe(1);
    expect(compteLignes($this->em, 'users'))->toBe(2);
});

it('purge les radiogrammes en conservant les campagnes', function () {
    $this->client->loginUser($this->superAdmin);
    $crawler = $this->client->request('POST', '/administration/base/apercu', [
        '_csrf_token' => token($this->client->request('GET', '/administration/base')),
        'action' => 'radiogrammes', 'site' => 'TST',
    ]);
    $this->client->request('POST', '/administration/base/executer', [
        '_csrf_token' => token($crawler), 'action' => 'radiogrammes', 'site' => 'TST',
    ]);

    expect(compteLignes($this->em, 'radiogrammes', "site = 'TST'"))->toBe(0);
    expect(compteLignes($this->em, 'boites', "site = 'TST'"))->toBe(0);
    expect(compteLignes($this->em, 'emprunts'))->toBe(0);
    expect(compteLignes($this->em, 'observations'))->toBe(0);
    expect(compteLignes($this->em, 'campagnes_soudures'))->toBe(0);

    // Campagne et lot conservés, mais vidés de leurs soudures.
    expect(compteLignes($this->em, 'campagnes'))->toBe(1);
    expect(compteLignes($this->em, 'lots'))->toBe(1);
});

it('purge les campagnes et repasse les boîtes en disponible', function () {
    $this->client->loginUser($this->superAdmin);
    $crawler = $this->client->request('POST', '/administration/base/apercu', [
        '_csrf_token' => token($this->client->request('GET', '/administration/base')),
        'action' => 'campagnes', 'site' => 'TST',
    ]);
    $this->client->request('POST', '/administration/base/executer', [
        '_csrf_token' => token($crawler), 'action' => 'campagnes', 'site' => 'TST',
    ]);

    expect(compteLignes($this->em, 'campagnes'))->toBe(0);
    expect(compteLignes($this->em, 'lots'))->toBe(0);
    expect(compteLignes($this->em, 'emprunts'))->toBe(0);

    $this->em->clear();
    $boite = $this->em->getRepository(Boite::class)->findOneBy(['numero' => 'B1']);
    expect($boite->getStatut())->toBe(Boite::STATUT_DISPONIBLE);

    // Radiogrammes et observations sur boîtes conservés.
    expect(compteLignes($this->em, 'radiogrammes', "site = 'TST'"))->toBe(1);
    expect(compteLignes($this->em, 'observations'))->toBe(1);
});

it('purge les utilisateurs hors super admins et réattribue leurs données', function () {
    $this->client->loginUser($this->superAdmin);
    $crawler = $this->client->request('POST', '/administration/base/apercu', [
        '_csrf_token' => token($this->client->request('GET', '/administration/base')),
        'action' => 'users', 'site' => '',
    ]);
    $this->client->request('POST', '/administration/base/executer', [
        '_csrf_token' => token($crawler), 'action' => 'users', 'site' => '',
    ]);

    $this->em->clear();
    $users = $this->em->getRepository(User::class)->findAll();
    expect($users)->toHaveCount(1);
    expect($users[0]->getEmail())->toBe('sa@wikiradio.fr');

    // La campagne et l'observation de l'admin supprimé passent au super admin.
    $campagne = $this->em->getRepository(Campagne::class)->findOneBy(['nom' => 'TST-1']);
    expect($campagne->getCreatedBy()->getEmail())->toBe('sa@wikiradio.fr');
    $observation = $this->em->getRepository(Observation::class)->findOneBy([]);
    expect($observation->getAuteur()->getEmail())->toBe('sa@wikiradio.fr');

    // Le lot perd son compte lié mais garde l'e-mail du responsable.
    $lot = $this->em->getRepository(Lot::class)->findOneBy([]);
    expect($lot->getResponsable())->toBeNull();
    expect($lot->getResponsableEmail())->toBe('acme@example.com');
});

it('purge le journal des mouvements en gardant la trace de la purge', function () {
    $this->em->persist((new \App\Entity\Mouvement())->setType('import')->setDescription('Import test')->setUser($this->adminPen));
    $this->em->persist((new \App\Entity\Mouvement())->setType('import')->setDescription('Import test 2')->setUser($this->adminPen));
    $this->em->flush();
    expect(compteLignes($this->em, 'mouvements'))->toBe(2);

    $this->client->loginUser($this->superAdmin);
    $crawler = $this->client->request('POST', '/administration/base/apercu', [
        '_csrf_token' => token($this->client->request('GET', '/administration/base')),
        'action' => 'mouvements', 'site' => '',
    ]);
    expect($crawler->filter('body')->text())->toContain('Mouvements du journal');

    $this->client->request('POST', '/administration/base/executer', [
        '_csrf_token' => token($crawler), 'action' => 'mouvements', 'site' => '',
    ]);

    // Seule l'entrée de traçabilité de la purge reste.
    $this->em->clear();
    $reste = $this->em->getRepository(\App\Entity\Mouvement::class)->findAll();
    expect($reste)->toHaveCount(1);
    expect($reste[0]->getType())->toBe('purge');
});

it('refuse une purge sans jeton CSRF', function () {
    $this->client->loginUser($this->superAdmin);
    $this->client->request('POST', '/administration/base/executer', [
        'action' => 'site', 'site' => 'TST',
    ]);

    expect($this->client->getResponse()->getStatusCode())->toBe(403);
    expect(compteLignes($this->em, 'radiogrammes', "site = 'TST'"))->toBe(1);
});
