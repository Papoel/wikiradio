<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;
use Override;

/**
 * Recherche les utilisateurs via la blind index : User::$email est chiffrée
 * et ne peut pas être interrogée directement par le provider « entity ».
 *
 * @implements UserProviderInterface<User>
 */
class UserProvider implements UserProviderInterface
{
    public function __construct(
        private readonly UserRepository $users
    ) {
    }

    #[Override]
    public function loadUserByIdentifier(string $identifier): User
    {
        $user = $this->users->findOneByEmail($identifier);
        if ($user === null) {
            throw new UserNotFoundException(sprintf('Aucun utilisateur trouvé pour « %s ».', $identifier));
        }

        return $user;
    }

    #[Override]
    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException();
        }

        $refresh = $this->users->find($user->getId());
        if ($refresh === null) {
            throw new UserNotFoundException();
        }

        return $refresh;
    }

    #[Override]
    public function supportsClass(string $class): bool
    {
        return $class === User::class;
    }
}
