<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Bundle\SecurityBundle\Security;

class AuditLogger
{
    public function __construct(
        #[Autowire(service: 'monolog.logger.audit')]
        private LoggerInterface $logger,
        private Security $security,
        private RequestStack $requestStack,
    ) {}

    /**
     * Enregistre une action sensible.
     * Ne jamais passer de mot de passe ni de données secrètes dans $context.
     */
    public function log(string $action, array $context = []): void
    {
        $user = $this->security->getUser();
        $request = $this->requestStack->getCurrentRequest();

        $this->logger->info($action, array_merge([
            'acteur' => $user?->getUserIdentifier() ?? 'anonyme',
            'ip' => $request?->getClientIp(),
        ], $context));
    }
}
