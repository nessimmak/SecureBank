<?php

namespace App\EventSubscriber;

use App\Service\AuditLogger;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;

class LoginAuditSubscriber implements EventSubscriberInterface
{
    public function __construct(private AuditLogger $audit) {}

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
            LoginFailureEvent::class => 'onLoginFailure',
            LogoutEvent::class => 'onLogout',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $this->audit->log('Connexion réussie', [
            'acteur' => $event->getUser()->getUserIdentifier(),
        ]);
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $identifiant = $event->getPassport()?->getBadge(UserBadge::class)?->getUserIdentifier();

        $bloque = $event->getException() instanceof TooManyLoginAttemptsAuthenticationException;

        $this->audit->log(
            $bloque ? 'Connexion bloquée (trop de tentatives)' : 'Connexion échouée',
            ['identifiant_saisi' => $this->nettoyer($identifiant)]
        );
    }

    public function onLogout(LogoutEvent $event): void
    {
        $user = $event->getToken()?->getUser();

        $this->audit->log('Déconnexion', [
            'acteur' => $user?->getUserIdentifier() ?? 'anonyme',
        ]);
    }

    /**
     * L'identifiant saisi vient de l'utilisateur : on le nettoie (sauts de ligne)
     * et on le tronque pour éviter l'injection dans les logs.
     */
    private function nettoyer(?string $valeur): string
    {
        $valeur = preg_replace('/[\r\n\t]+/', ' ', $valeur ?? 'inconnu');

        return mb_substr($valeur, 0, 100);
    }
}
