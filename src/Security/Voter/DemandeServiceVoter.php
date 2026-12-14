<?php

namespace App\Security\Voter;

use App\Entity\DemandeService;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Règle d'accès : une demande n'est visible que par le client qui l'a faite.
 */
final class DemandeServiceVoter extends Voter
{
    public const VIEW = 'DEMANDE_VIEW';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::VIEW && $subject instanceof DemandeService;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var DemandeService $subject */
        return $subject->getClient()?->getId() === $user->getId();
    }
}
