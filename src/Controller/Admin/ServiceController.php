<?php

namespace App\Controller\Admin;

use App\Entity\Service;
use App\Form\ServiceType;
use App\Repository\ServiceRepository;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/service')]
final class ServiceController extends AbstractController
{
    #[Route(name: 'app_admin_service_index', methods: ['GET'])]
    public function index(ServiceRepository $serviceRepository): Response
    {
        return $this->render('admin/service/index.html.twig', [
            'services' => $serviceRepository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_admin_service_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, AuditLogger $audit): Response
    {
        $service = new Service();
        $form = $this->createForm(ServiceType::class, $service, ['is_new' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $imageFile */
            $imageFile = $form->get('imageFile')->getData();
            $service->setImage($this->uploadImage($imageFile));

            $entityManager->persist($service);
            $entityManager->flush();
            $audit->log('service_cree', $service->getNom());

            $this->addFlash('success', 'Le service a été ajouté avec succès.');
            return $this->redirectToRoute('app_admin_service_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/service/new.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_service_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Service $service): Response
    {
        return $this->render('admin/service/show.html.twig', [
            'service' => $service,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_service_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Service $service, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ServiceType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();
            // Une nouvelle image a été choisie : on remplace l'ancienne
            if ($imageFile) {
                $this->deleteImage($service->getImage());
                $service->setImage($this->uploadImage($imageFile));
            }

            $entityManager->flush();

            $this->addFlash('success', 'Le service a été modifié avec succès.');
            return $this->redirectToRoute('app_admin_service_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/service/edit.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_service_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Service $service, EntityManagerInterface $entityManager, AuditLogger $audit): Response
    {
        // Vérification du jeton CSRF : la suppression ne peut venir que de notre formulaire
        if (!$this->isCsrfTokenValid('delete' . $service->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Action refusée : jeton de sécurité invalide.');
            return $this->redirectToRoute('app_admin_service_index', [], Response::HTTP_SEE_OTHER);
        }

        // Un service déjà demandé par des clients ne peut pas être supprimé (historique à conserver)
        if (count($service->getDemandes()) > 0) {
            $this->addFlash('warning', 'Ce service a déjà été demandé par des clients : désactivez-le plutôt que de le supprimer.');
            return $this->redirectToRoute('app_admin_service_index', [], Response::HTTP_SEE_OTHER);
        }

        $this->deleteImage($service->getImage());
        $nom = $service->getNom();
        $entityManager->remove($service);
        $entityManager->flush();
        $audit->log('service_supprime', $nom);

        $this->addFlash('success', 'Le service a été supprimé.');
        return $this->redirectToRoute('app_admin_service_index', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * Enregistre l'image avec un nom aléatoire et une extension déduite du contenu réel du fichier.
     */
    private function uploadImage(UploadedFile $file): string
    {
        $newFilename = bin2hex(random_bytes(16)) . '.' . $file->guessExtension();
        $file->move($this->getParameter('services_directory'), $newFilename);

        return $newFilename;
    }

    /**
     * Supprime une image du disque (basename empêche toute sortie du dossier).
     */
    private function deleteImage(?string $filename): void
    {
        if (!$filename) {
            return;
        }
        $path = $this->getParameter('services_directory') . '/' . basename($filename);
        if (is_file($path)) {
            unlink($path);
        }
    }
}
