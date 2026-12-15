<?php

namespace App\Service;

use App\Entity\AuditLog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Enregistre les actions sensibles dans le journal d'audit.
 * À appeler APRÈS l'opération principale (après son flush).
 */
final class AuditLogger
{
    /** Liste fermée des actions : toute autre valeur est refusée. */
    public const ACTIONS = [
        'connexion_reussie' => 'Connexion réussie',
        'connexion_echouee' => 'Connexion échouée',
        'mot_de_passe_modifie' => 'Mot de passe modifié',
        'client_bloque' => 'Client bloqué',
        'client_debloque' => 'Client débloqué',
        'compte_ouvert' => 'Compte ouvert',
        'compte_cloture' => 'Compte clôturé',
        'virement_demande' => 'Virement demandé',
        'transaction_validee' => 'Transaction validée',
        'transaction_refusee' => 'Transaction refusée',
        'demande_acceptee' => 'Demande de service acceptée',
        'demande_refusee' => 'Demande de service refusée',
        'service_cree' => 'Service créé',
        'service_supprime' => 'Service supprimé',
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requestStack,
        private readonly Security $security,
    ) {}

    public function log(string $action, ?string $details = null, ?string $acteur = null): void
    {
        if (!isset(self::ACTIONS[$action])) {
            throw new \InvalidArgumentException('Action de journal inconnue : ' . $action);
        }

        // Par défaut, l'acteur est l'utilisateur connecté
        $acteur ??= $this->security->getUser()?->getUserIdentifier();
        $ip = $this->requestStack->getCurrentRequest()?->getClientIp();

        $this->entityManager->persist(new AuditLog(
            $action,
            $this->nettoyer($acteur, 180),
            $ip,
            $this->nettoyer($details, 1000),
        ));
        $this->entityManager->flush();
    }

    /**
     * Supprime les retours à la ligne et caractères de contrôle (empêche de fabriquer de fausses lignes
     * de journal) et tronque le texte.
     */
    private function nettoyer(?string $valeur, int $max): ?string
    {
        if ($valeur === null) {
            return null;
        }

        $valeur = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $valeur) ?? '';

        return mb_substr(trim($valeur), 0, $max);
    }
}
