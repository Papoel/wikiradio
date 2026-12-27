<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    private const USERS = [
        ['bruce.wayne@gotham.city', 'Admin1234', ['ROLE_SUPER_ADMIN'], [], 'Bruce Wayne'],
        ['chris@wikiradio.fr', 'Penly1234', ['ROLE_ADMIN'], ['PEN'], 'Christopher Gosselin']
    ];

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::USERS as [$email, $password, $roles, $sites, $nom]) {
            $user = $manager->getRepository(User::class)->findOneBy(['email' => $email]) ?? new User();
            $user->setEmail($email)->setRoles($roles)->setSites($sites)->setNom($nom);
            $user->setPassword($this->passwordHasher->hashPassword($user, $password));
            $manager->persist($user);
        }

        $manager->flush();
    }
}
