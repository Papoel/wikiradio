<?php

declare(strict_types=1);

use App\Entity\Boite;
use App\Entity\Campagne;
use App\Entity\Emprunt;
use App\Entity\Lot;
use App\Entity\Relance;
use App\Entity\User;
use App\Services\RelanceService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;

beforeEach(function () {
    self::bootKernel();
    $this->em = self::getContainer()->get(EntityManagerInterface::class);

    $schema = new SchemaTool($this->em);
    $metadata = $this->em->getMetadataFactory()->getAllMetadata();
    $schema->dropSchema($metadata);
    $schema->createSchema($metadata);

    $user = (new User())->setEmail('charge@wikiradio.fr')->setPassword('x')->setRoles(['ROLE_SUPER_ADMIN']);
    $campagne = (new Campagne())->setNom('1P2728')->setSite('PEN')->setCreatedBy($user);
    $this->lot = (new Lot())->setEntreprise('ENDEL')->setResponsableEmail('endel@example.com')
        ->setDateRetourPrevue(new DateTimeImmutable('2099-06-30'));
    $campagne->addLot($this->lot);
    $boite = (new Boite())->setSite('PEN')->setNumero('100')->setStatut(Boite::STATUT_SORTIE);
    $this->emprunt = (new Emprunt())->setBoite($boite)->setCampagne($campagne)->setLot($this->lot)
        ->setEmprunteur('Agent')->setDateRetourPrevue(new DateTimeImmutable('2099-06-30'));
    foreach ([$user, $campagne, $boite, $this->emprunt] as $entity) {
        $this->em->persist($entity);
    }
    $this->em->flush();
    $this->em->refresh($this->lot);
    $this->service = self::getContainer()->get(RelanceService::class);
});

test('le calendrier envoie chaque étape une seule fois', function (string ...$jours) {
    foreach ($jours as $jour) {
        $this->service->envoyerDues(new DateTimeImmutable($jour));
    }

    $etapes = array_map(static fn (Relance $r): string => $r->getEtape(), $this->em->getRepository(Relance::class)->findBy([], ['id' => 'ASC']));
    expect($etapes)->toBe(['J-7', 'J', 'J+7', 'J+14']);
    self::assertEmailCount(4);
})->with([
    'passage quotidien' => ['2099-06-22', '2099-06-23', '2099-06-24', '2099-06-30', '2099-07-01', '2099-07-07', '2099-07-08', '2099-07-14'],
]);

test('la relance part au responsable avec le chargé d\'affaires en copie', function () {
    $this->service->envoyerDues(new DateTimeImmutable('2099-06-23'));

    $email = self::getMailerMessage();
    self::assertEmailAddressContains($email, 'To', 'endel@example.com');
    self::assertEmailAddressContains($email, 'Cc', 'charge@wikiradio.fr');
    self::assertEmailHtmlBodyContains($email, '30/06/2099');
    expect($email->getSubject())->toContain('campagne « PEN-1P2728 »');
});

test('rien ne part après le retour des boîtes, ni en simulation', function () {
    expect($this->service->envoyerDues(new DateTimeImmutable('2099-06-23'), true))->toHaveCount(1);
    self::assertEmailCount(0);

    $this->emprunt->setDateRetourEffective(new DateTimeImmutable('2099-06-20'));
    $this->em->flush();

    expect($this->service->envoyerDues(new DateTimeImmutable('2099-07-30')))->toBeEmpty();
});

test('une relance manuelle remplace l\'étape du jour et annonce la suivante', function () {
    $jour = new DateTimeImmutable('2099-06-24');
    $this->service->relancerLot($this->lot, $jour);

    expect($this->service->envoyerDues($jour))->toBeEmpty()
        ->and($this->service->prochaineRelance($this->lot, $jour)->format('Y-m-d'))->toBe('2099-06-30');
});
