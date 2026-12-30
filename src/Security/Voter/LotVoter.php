<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Lot;
use App\Entity\User;
use App\Services\SiteScope;
use Override;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * LOT_VOIR : périmètre de sites, ou responsable du lot même hors de ses
 * sites (le compte du responsable est lié au lot).
 * LOT_GERER : admins, ou responsable dont l'e-mail est celui du lot.
 *
 * @extends Voter<string, Lot>
 */
final class LotVoter extends Voter
{
    public const string VOIR = 'lot_voir';
    public const string GERER = 'lot_gerer';

    public function __construct(
        private readonly Security $security,
        private readonly SiteScope $scope,
    ) {
    }

    #[Override]
    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Lot && \in_array($attribute, [self::VOIR, self::GERER], true);
    }

    #[Override]
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if ($attribute === self::GERER && $this->security->isGranted('ROLE_ADMIN')) {
            return true;
        }

        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }
        if ($user->gereLot($subject)) {
            return true;
        }

        return $attribute === self::VOIR && $this->scope->autorise($subject->getCampagne()->getSite());
    }
}
