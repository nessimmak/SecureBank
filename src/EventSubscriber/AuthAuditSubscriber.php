<?php

namespace App\EventSubscriber;

use App\Service\AuditLogger;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Journalise automatiquement toutes les connexions réussies et échouées.
 * Aucun mot de passe n'est jamais enregistré : seulement l'identifiant saisi et le motif de l'échec.
 */
final class AuthAuditSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly AuditLogger $audit) {}

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
            LoginFailureEvent::class => 'onLoginFailure',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $this->audit->log(
            'connexion_reussie',
            null,
            $event->getUser()->getUserIdentifier(),
        );
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        // L'identifiant tapé dans le formulaire (jamais le mot de passe)
        $passport = $event->getPassport();
        $identifiant = $passport?->hasBadge(UserBadge::class)
            ? $passport->getBadge(UserBadge::class)?->getUserIdentifier()
            : null;

        $this->audit->log(
            'connexion_echouee',
            'Motif : ' . $event->getException()->getMessageKey(),
            $identifiant ?? 'inconnu',
        );
    }
}
