<?php

namespace App\Controller;

use App\Entity\Compte;
use App\Repository\CompteRepository;
use App\Repository\TransactionRepository;
use App\Security\Voter\CompteVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_CLIENT')]
#[Route('/comptes')]
final class MesComptesController extends AbstractController
{
    private const TYPES = ['virement', 'depot', 'retrait'];
    private const PAR_PAGE = 10;

    #[Route('', name: 'app_mes_comptes', methods: ['GET'])]
    public function index(CompteRepository $repository): Response
    {
        // Uniquement les comptes de l'utilisateur connecté
        return $this->render('mes_comptes/index.html.twig', [
            'comptes' => $repository->findBy(['client' => $this->getUser()], ['id' => 'ASC']),
        ]);
    }

    #[Route('/{id}', name: 'app_mes_comptes_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Request $request, Compte $compte, TransactionRepository $transactionRepository): Response
    {
        // Le Voter vérifie que ce compte appartient bien à l'utilisateur connecté
        $this->denyAccessUnlessGranted(CompteVoter::VIEW, $compte);

        // Tous les filtres sont validés : toute valeur incorrecte est simplement ignorée
        $type = $request->query->getString('type');
        $filtres = [
            'type' => in_array($type, self::TYPES, true) ? $type : null,
            'dateDebut' => $this->lireDate($request->query->getString('du')),
            'dateFin' => $this->lireDate($request->query->getString('au')),
            'montantMin' => $this->lireMontant($request->query->getString('min')),
            'montantMax' => $this->lireMontant($request->query->getString('max')),
        ];
        $page = max(1, (int) $request->query->get('page', 1));

        $historique = $transactionRepository->findHistorique($compte, $filtres, $page, self::PAR_PAGE);
        $total = count($historique);

        return $this->render('mes_comptes/show.html.twig', [
            'compte' => $compte,
            'transactions' => $historique,
            'total' => $total,
            'page' => $page,
            'nbPages' => max(1, (int) ceil($total / self::PAR_PAGE)),
            'filtres' => [
                'type' => $type,
                'du' => $request->query->getString('du'),
                'au' => $request->query->getString('au'),
                'min' => $request->query->getString('min'),
                'max' => $request->query->getString('max'),
            ],
        ]);
    }

    private function lireDate(string $valeur): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
        $erreurs = \DateTimeImmutable::getLastErrors();

        return ($date && (!$erreurs || ($erreurs['warning_count'] === 0 && $erreurs['error_count'] === 0))) ? $date : null;
    }

    private function lireMontant(string $valeur): ?string
    {
        $valeur = str_replace(',', '.', trim($valeur));

        return (is_numeric($valeur) && (float) $valeur >= 0 && (float) $valeur < 1e12)
            ? number_format((float) $valeur, 3, '.', '')
            : null;
    }
}
