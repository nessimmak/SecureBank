<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void {}

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if (!$user instanceof User) {
            return;
        }

        // Vérifié APRÈS le mot de passe : on ne révèle pas qu'un compte est bloqué
        // à quelqu'un qui n'en connaît pas le mot de passe
        if (!$user->isActivate()) {
            throw new CustomUserMessageAccountStatusException(
                'Votre compte a été bloqué. Veuillez contacter la banque.'
            );
        }
    }
}
