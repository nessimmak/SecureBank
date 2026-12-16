<?php

namespace App\Controller\Admin;

use App\Pagination\Page;
use App\Entity\DemandeService;
use App\Repository\DemandeServiceRepository;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/demandes')]
final class DemandeServiceController extends AbstractController
{
    private const STATUTS = ['en_attente', 'acceptee', 'refusee'];

    #[Route(name: 'app_admin_demande_index', methods: ['GET'])]
    public function index(Request $request, DemandeServiceRepository $repository): Response
    {
        // Le filtre est validé : toute valeur hors de la liste autorisée est ignorée
        $statut = $request->query->getString('statut');
        if (!in_array($statut, self::STATUTS, true)) {
            $statut = null;
        }

        return $this->render('admin/demande_service/index.html.twig', [
            'demandes' => Page::depuis(
                $repository->parStatutQueryBuilder($statut),
                max(1, (int) $request->query->get('page', 1))
            ),
            'statut' => $statut,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_demande_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(DemandeService $demande): Response
    {
        return $this->render('admin/demande_service/show.html.twig', [
            'demande' => $demande,
        ]);
    }

    #[Route('/{id}/traiter', name: 'app_admin_demande_process', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function process(Request $request, DemandeService $demande, EntityManagerInterface $entityManager, AuditLogger $audit): Response
    {
        $redirect = $this->redirectToRoute('app_admin_demande_show', ['id' => $demande->getId()], Response::HTTP_SEE_OTHER);

        if (!$this->isCsrfTokenValid('traiter' . $demande->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action refusée : jeton de sécurité invalide.');
            return $redirect;
        }

        // Une demande déjà traitée ne peut plus être modifiée
        if ($demande->getStatut() !== 'en_attente') {
            $this->addFlash('warning', 'Cette demande a déjà été traitée.');
            return $redirect;
        }

        // La décision doit faire partie des valeurs autorisées
        $decision = $request->getPayload()->getString('decision');
        if (!in_array($decision, ['acceptee', 'refusee'], true)) {
            $this->addFlash('danger', 'Décision invalide.');
            return $redirect;
        }

        $commentaire = trim($request->getPayload()->getString('commentaire'));

        $demande->setStatut($decision);
        $demande->setDateTraitement(new \DateTimeImmutable());
        $demande->setCommentaire($commentaire !== '' ? mb_substr($commentaire, 0, 500) : null);
        $entityManager->flush();
        $audit->log(
            $decision === 'acceptee' ? 'demande_acceptee' : 'demande_refusee',
            'Demande n° ' . $demande->getId() . ' — ' . $demande->getService()->getNom(),
        );

        $this->addFlash('success', $decision === 'acceptee' ? 'La demande a été acceptée.' : 'La demande a été refusée.');
        return $redirect;
    }

    #[Route('/{id}/justificatif', name: 'app_admin_demande_justificatif', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function justificatif(DemandeService $demande): Response
    {
        if (!$demande->getJustificatif()) {
            throw $this->createNotFoundException();
        }

        // basename() empêche toute sortie du dossier des justificatifs
        $path = $this->getParameter('justificatifs_directory') . '/' . basename($demande->getJustificatif());
        if (!is_file($path)) {
            throw $this->createNotFoundException('Fichier introuvable.');
        }

        $response = new BinaryFileResponse($path);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, basename($path));
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
