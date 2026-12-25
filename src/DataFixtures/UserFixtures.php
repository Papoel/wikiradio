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
        ['admin@wikiradio.fr', 'Admin2026!', ['ROLE_ADMIN']],
        ['operateur@wikiradio.fr', 'Operateur2026!', []],
    ];

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::USERS as [$email, $password, $roles]) {
            $user = $manager->getRepository(User::class)->findOneBy(['email' => $email]) ?? new User();
            $user->setEmail($email)->setRoles($roles);
            $user->setPassword($this->passwordHasher->hashPassword($user, $password));
            $manager->persist($user);
        }

        $manager->flush();
    }
}
