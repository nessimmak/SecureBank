<?php

namespace App\Security\Voter;

use App\Entity\Compte;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Règle d'accès : un compte bancaire n'est visible que par son titulaire.
 */
final class CompteVoter extends Voter
{
    public const VIEW = 'COMPTE_VIEW';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::VIEW && $subject instanceof Compte;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var Compte $subject */
        return $subject->getClient()?->getId() === $user->getId();
    }
}
