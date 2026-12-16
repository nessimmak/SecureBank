<?php

namespace App\Controller\Admin;

use App\Pagination\Page;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/clients')]
final class ClientController extends AbstractController
{
    #[Route(name: 'app_admin_client_index', methods: ['GET'])]
    public function index(Request $request, UserRepository $userRepository): Response
    {
        $search = trim($request->query->getString('q'));

        return $this->render('admin/client/index.html.twig', [
            'clients' => Page::depuis($userRepository->clientsQueryBuilder($search ?: null), max(1, (int) $request->query->get('page', 1))),
            'search' => $search,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_client_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(User $client): Response
    {
        $this->denyUnlessClient($client);

        return $this->render('admin/client/show.html.twig', [
            'client' => $client,
        ]);
    }

    #[Route('/{id}/toggle', name: 'app_admin_client_toggle', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function toggle(Request $request, User $client, EntityManagerInterface $entityManager, AuditLogger $audit): Response
    {
        $this->denyUnlessClient($client);

        // Protection CSRF : seul notre propre bouton peut bloquer ou débloquer un client
        if (!$this->isCsrfTokenValid('toggle' . $client->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action refusée : jeton de sécurité invalide.');
            return $this->redirectToRoute('app_admin_client_index', [], Response::HTTP_SEE_OTHER);
        }

        $client->setIsActivate(!$client->isActivate());
        $entityManager->flush();
        $audit->log(
            $client->isActivate() ? 'client_debloque' : 'client_bloque',
            'Client : ' . $client->getEmail(),
        );

        $this->addFlash(
            'success',
            $client->isActivate() ? 'Le client a été débloqué.' : 'Le client a été bloqué.'
        );

        return $this->redirectToRoute('app_admin_client_show', ['id' => $client->getId()], Response::HTTP_SEE_OTHER);
    }

    /**
     * Cette section gère uniquement les clients : on refuse d'agir sur un administrateur.
     */
    private function denyUnlessClient(User $user): void
    {
        if (!in_array('ROLE_CLIENT', $user->getRoles(), true)) {
            throw $this->createNotFoundException();
        }
    }
}
