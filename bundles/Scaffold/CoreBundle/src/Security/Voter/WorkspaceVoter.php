<?php

declare(strict_types=1);

namespace Scaffold\CoreBundle\Security\Voter;

use Scaffold\CoreBundle\Entity\AbstractUser;
use Scaffold\CoreBundle\Entity\AbstractWorkspace;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class WorkspaceVoter extends Voter
{
    public const string MEMBER = 'WORKSPACE_MEMBER';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::MEMBER && $subject instanceof AbstractWorkspace;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof AbstractUser) {
            return false;
        }

        /* @var AbstractWorkspace $subject */
        return $subject->getUsers()->contains($user);
    }
}
