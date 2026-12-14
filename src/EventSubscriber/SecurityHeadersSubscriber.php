<?php

namespace App\EventSubscriber;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Ajoute les en-têtes de sécurité HTTP à toutes les réponses du site.
 */
final class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Security $security,
        #[Autowire('%kernel.debug%')] private readonly bool $debug,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => 'onKernelResponse'];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $headers = $event->getResponse()->headers;

        // Le site ne peut pas être affiché dans un cadre d'un autre site (anti-clickjacking)
        $headers->set('X-Frame-Options', 'DENY');

        // Le navigateur ne doit pas deviner le type d'un fichier (un fichier déguisé n'est pas exécuté)
        $headers->set('X-Content-Type-Options', 'nosniff');

        // Limite les informations d'adresse transmises aux autres sites
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Désactive les fonctions du navigateur dont une banque n'a pas besoin
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // Isole la page des fenêtres ouvertes par d'autres sites
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        // On ne révèle pas la technologie du serveur
        header_remove('X-Powered-By');

        // Pages d'un utilisateur connecté : jamais de copie conservée par le navigateur
        // (le bouton « Retour » après la déconnexion ne réaffiche pas de données bancaires)
        if ($request->hasPreviousSession() && $this->security->getUser()) {
            $headers->set('Cache-Control', 'no-store, private');
            $headers->set('Pragma', 'no-cache');
        }

        // En développement, la barre de débogage de Symfony n'est pas compatible avec la CSP.
        // Ces protections sont donc actives uniquement en production.
        if (!$this->debug) {
            $headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline'",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data:",
                "font-src 'self' data:",
                "connect-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]));

            // Force le HTTPS pendant un an (uniquement si la requête arrive en HTTPS)
            if ($request->isSecure()) {
                $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            }
        }
    }
}
