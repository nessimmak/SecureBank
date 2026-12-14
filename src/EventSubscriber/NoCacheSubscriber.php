<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class NoCacheSubscriber implements EventSubscriberInterface
{
    public function __construct(private TokenStorageInterface $tokenStorage) {}

    public static function getSubscribedEvents(): array
    {
        // Priorité -2000 : s'exécute après le listener de session de Symfony (-1000)
        return [KernelEvents::RESPONSE => ['onKernelResponse', -2000]];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        // Uniquement pour les utilisateurs connectés
        if (null === $this->tokenStorage->getToken()?->getUser()) {
            return;
        }

        $response = $event->getResponse();
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
    }
}
