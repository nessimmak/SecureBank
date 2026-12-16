<?php

namespace App\Controller\Admin;

use App\Pagination\Page;
use App\Entity\Compte;
use App\Entity\Transaction;
use App\Form\CompteType;
use App\Repository\CompteRepository;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/comptes')]
final class CompteController extends AbstractController
{
    #[Route(name: 'app_admin_compte_index', methods: ['GET'])]
    public function index(Request $request, CompteRepository $compteRepository): Response
    {
        $search = trim($request->query->getString('q'));

        return $this->render('admin/compte/index.html.twig', [
            'comptes' => Page::depuis(
                $compteRepository->rechercheQueryBuilder($search ?: null),
                max(1, (int) $request->query->get('page', 1))
            ),
            'search' => $search,
        ]);
    }

    #[Route('/new', name: 'app_admin_compte_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, CompteRepository $compteRepository, AuditLogger $audit): Response
    {
        $compte = new Compte();
        $form = $this->createForm(CompteType::class, $compte, ['is_new' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Le RIB est généré par le serveur : l'administrateur ne le saisit jamais
            $compte->setRib($this->generateRib($compteRepository));

            $depot = number_format((float) ($form->get('depotInitial')->getData() ?? 0), 3, '.', '');
            if ((float) $depot > 0) {
                $compte->setSolde($depot);

                // Le dépôt initial crée une vraie transaction : le solde reste cohérent avec l'historique
                $transaction = new Transaction();
                $transaction->setType('depot');
                $transaction->setMontant($depot);
                $transaction->setMotif("Dépôt initial à l'ouverture du compte");
                $transaction->setStatut('validee');
                $transaction->setCompteDestination($compte);
                $entityManager->persist($transaction);
            }

            $entityManager->persist($compte);
            $entityManager->flush();
            $audit->log('compte_ouvert', 'RIB ' . $compte->getRib() . ' — ' . $compte->getClient()->getEmail());


            $this->addFlash('success', 'Le compte ' . $compte->getRib() . ' a été créé avec succès.');
            return $this->redirectToRoute('app_admin_compte_show', ['id' => $compte->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/compte/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_compte_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Compte $compte): Response
    {
        // Historique complet du compte : transactions émises et reçues, les plus récentes d'abord
        $transactions = array_merge(
            $compte->getTransactionsEmises()->toArray(),
            $compte->getTransactionsRecues()->toArray(),
        );
        $transactions = array_unique($transactions, SORT_REGULAR);
        usort($transactions, fn(Transaction $a, Transaction $b) => $b->getDateTransaction() <=> $a->getDateTransaction());

        return $this->render('admin/compte/show.html.twig', [
            'compte' => $compte,
            'transactions' => $transactions,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_compte_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Compte $compte, EntityManagerInterface $entityManager): Response
    {
        if ($compte->getStatut() === 'cloture') {
            $this->addFlash('warning', 'Un compte clôturé ne peut plus être modifié.');
            return $this->redirectToRoute('app_admin_compte_show', ['id' => $compte->getId()], Response::HTTP_SEE_OTHER);
        }

        $form = $this->createForm(CompteType::class, $compte);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Le compte a été modifié avec succès.');
            return $this->redirectToRoute('app_admin_compte_show', ['id' => $compte->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/compte/edit.html.twig', [
            'compte' => $compte,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/cloturer', name: 'app_admin_compte_close', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function close(Request $request, Compte $compte, EntityManagerInterface $entityManager, AuditLogger $audit): Response
    {
        if (!$this->isCsrfTokenValid('close' . $compte->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action refusée : jeton de sécurité invalide.');
            return $this->redirectToRoute('app_admin_compte_show', ['id' => $compte->getId()], Response::HTTP_SEE_OTHER);
        }

        // Règle bancaire : on ne clôture qu'un compte dont le solde est nul
        if (abs((float) $compte->getSolde()) > 0.0005) {
            $this->addFlash('warning', 'Impossible de clôturer : le solde du compte doit être égal à 0.');
            return $this->redirectToRoute('app_admin_compte_show', ['id' => $compte->getId()], Response::HTTP_SEE_OTHER);
        }

        $compte->setStatut('cloture');
        $entityManager->flush();
        $audit->log('compte_cloture', 'RIB ' . $compte->getRib());

        $this->addFlash('success', 'Le compte a été clôturé.');
        return $this->redirectToRoute('app_admin_compte_show', ['id' => $compte->getId()], Response::HTTP_SEE_OTHER);
    }

    /**
     * Génère un RIB tunisien fictif de 20 chiffres : 2 (banque) + 3 (agence) + 13 (compte) + 2 (clé de contrôle).
     */
    private function generateRib(CompteRepository $compteRepository): string
    {
        do {
            $base = '99' . '001' . str_pad((string) random_int(0, 9999999999999), 13, '0', STR_PAD_LEFT);
            $key = 97 - $this->mod97($base . '00');
            $rib = $base . str_pad((string) $key, 2, '0', STR_PAD_LEFT);
        } while ($compteRepository->findOneBy(['rib' => $rib]) !== null);

        return $rib;
    }

    /**
     * Reste de la division par 97 d'un très grand nombre écrit sous forme de texte.
     */
    private function mod97(string $number): int
    {
        $remainder = 0;
        foreach (str_split($number) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 97;
        }

        return $remainder;
    }
}
