<?php

namespace App\Controller\Admin;

use App\Pagination\Page;
use App\Entity\Transaction;
use App\Repository\TransactionRepository;
use App\Service\AuditLogger;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/transactions')]
final class TransactionController extends AbstractController
{
    private const STATUTS = ['en_attente', 'validee', 'refusee'];
    private const TYPES = ['virement', 'depot', 'retrait'];

    #[Route(name: 'app_admin_transaction_index', methods: ['GET'])]
    public function index(Request $request, TransactionRepository $repository): Response
    {
        // Les filtres sont validés : toute valeur hors des listes autorisées est ignorée
        $statut = $request->query->getString('statut');
        $type = $request->query->getString('type');
        $statut = in_array($statut, self::STATUTS, true) ? $statut : null;
        $type = in_array($type, self::TYPES, true) ? $type : null;

        return $this->render('admin/transaction/index.html.twig', [
            'transactions' => Page::depuis(
                $repository->rechercheQueryBuilder($statut, $type),
                max(1, (int) $request->query->get('page', 1))
            ),
            'statut' => $statut,
            'type' => $type,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_transaction_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Transaction $transaction): Response
    {
        return $this->render('admin/transaction/show.html.twig', [
            'transaction' => $transaction,
        ]);
    }

    #[Route('/{id}/traiter', name: 'app_admin_transaction_process', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function process(Request $request, Transaction $transaction, EntityManagerInterface $entityManager, AuditLogger $audit): Response
    {
        $redirect = $this->redirectToRoute('app_admin_transaction_show', ['id' => $transaction->getId()], Response::HTTP_SEE_OTHER);

        if (!$this->isCsrfTokenValid('traiter-trx' . $transaction->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action refusée : jeton de sécurité invalide.');
            return $redirect;
        }

        $decision = $request->getPayload()->getString('decision');
        if (!in_array($decision, ['validee', 'refusee'], true)) {
            $this->addFlash('danger', 'Décision invalide.');
            return $redirect;
        }

        // Tout se passe dans une seule transaction SQL : soit tout réussit, soit rien n'est modifié
        $erreur = $entityManager->wrapInTransaction(function () use ($entityManager, $transaction, $decision): ?string {
            // Verrou : une deuxième validation simultanée devra attendre la fin de celle-ci
            $entityManager->refresh($transaction, LockMode::PESSIMISTIC_WRITE);

            if ($transaction->getStatut() !== 'en_attente') {
                return 'Cette transaction a déjà été traitée.';
            }

            if ($decision === 'validee') {
                $erreur = $this->appliquer($entityManager, $transaction);
                if ($erreur !== null) {
                    return $erreur;
                }
            }

            $transaction->setStatut($decision);

            return null;
        });

        if ($erreur !== null) {
            $this->addFlash('warning', $erreur);
        } else {
            $audit->log(
                $decision === 'validee' ? 'transaction_validee' : 'transaction_refusee',
                $transaction->getReference() . ' — ' . $transaction->getMontant() . ' TND',
            );
            $this->addFlash('success', $decision === 'validee' ? 'La transaction a été validée et les soldes mis à jour.' : 'La transaction a été refusée.');
        }

        return $redirect;
    }

    /**
     * Applique la transaction sur les soldes. Retourne un message d'erreur, ou null si tout est correct.
     * Aucune modification n'est faite tant que toutes les vérifications ne sont pas passées.
     */
    private function appliquer(EntityManagerInterface $entityManager, Transaction $transaction): ?string
    {
        $source = $transaction->getCompteSource();
        $destination = $transaction->getCompteDestination();
        $type = $transaction->getType();
        $montant = $this->versMillimes($transaction->getMontant());

        if ($montant <= 0) {
            return 'Montant invalide.';
        }
        if ($type === 'virement' && (!$source || !$destination || $source->getId() === $destination->getId())) {
            return 'Virement invalide : il faut deux comptes différents.';
        }
        if ($type === 'depot' && !$destination) {
            return 'Dépôt invalide : aucun compte destinataire.';
        }
        if ($type === 'retrait' && !$source) {
            return 'Retrait invalide : aucun compte émetteur.';
        }

        // On verrouille et recharge les comptes dans un ordre fixe (par id) pour éviter les blocages croisés
        $comptes = array_filter([$source, $destination]);
        usort($comptes, fn($a, $b) => $a->getId() <=> $b->getId());
        foreach ($comptes as $compte) {
            $entityManager->refresh($compte, LockMode::PESSIMISTIC_WRITE);
            if ($compte->getStatut() !== 'actif') {
                return 'Le compte ' . $compte->getRib() . " n'est pas actif.";
            }
        }

        if ($source && $this->versMillimes($source->getSolde()) < $montant) {
            return 'Solde insuffisant sur le compte émetteur.';
        }

        // Toutes les vérifications sont passées : on modifie les soldes
        if ($source) {
            $source->setSolde($this->depuisMillimes($this->versMillimes($source->getSolde()) - $montant));
        }
        if ($destination) {
            $destination->setSolde($this->depuisMillimes($this->versMillimes($destination->getSolde()) + $montant));
        }

        return null;
    }

    private function versMillimes(string $montant): int
    {
        return (int) round(((float) $montant) * 1000);
    }

    private function depuisMillimes(int $millimes): string
    {
        return number_format($millimes / 1000, 3, '.', '');
    }
}
