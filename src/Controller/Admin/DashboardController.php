<?php

namespace App\Controller\Admin;

use App\Repository\CompteRepository;
use App\Repository\DemandeServiceRepository;
use App\Repository\TransactionRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard')]
    public function index(
        UserRepository $userRepository,
        CompteRepository $compteRepository,
        TransactionRepository $transactionRepository,
        DemandeServiceRepository $demandeServiceRepository,
    ): Response {
        return $this->render('admin/dashboard/index.html.twig', [
            'nbUtilisateurs' => $userRepository->count([]),
            'nbComptes' => $compteRepository->count([]),
            'nbTransactions' => $transactionRepository->count([]),
            'nbDemandesEnAttente' => $demandeServiceRepository->count(['statut' => 'en_attente']),
        ]);
    }
}
