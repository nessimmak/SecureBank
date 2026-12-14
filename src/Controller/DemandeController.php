<?php

namespace App\Controller;

use App\Entity\DemandeService;
use App\Entity\Service;
use App\Entity\User;
use App\Repository\DemandeServiceRepository;
use App\Security\Voter\DemandeServiceVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\File;

#[IsGranted('ROLE_CLIENT')]
final class DemandeController extends AbstractController
{
    #[Route('/demandes', name: 'app_demande_index', methods: ['GET'])]
    public function index(DemandeServiceRepository $repository): Response
    {
        // Uniquement les demandes de l'utilisateur connecté
        return $this->render('demande/index.html.twig', [
            'demandes' => $repository->findBy(['client' => $this->getUser()], ['dateDemande' => 'DESC']),
        ]);
    }

    #[Route('/services/{id}/demander', name: 'app_demande_new', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function new(
        Request $request,
        Service $service,
        EntityManagerInterface $entityManager,
        DemandeServiceRepository $repository,
    ): Response {
        if (!$service->isDisponible()) {
            throw $this->createNotFoundException();
        }

        /** @var User $user */
        $user = $this->getUser();

        // Pas de doublon : une seule demande en attente par service
        if ($repository->findOneBy(['client' => $user, 'service' => $service, 'statut' => 'en_attente'])) {
            $this->addFlash('warning', 'Vous avez déjà une demande en attente pour ce service.');
            return $this->redirectToRoute('app_demande_index');
        }

        $form = $this->createFormBuilder()
            ->add('justificatifFile', FileType::class, [
                'label' => 'Justificatif (facultatif)',
                'required' => false,
                'help' => 'PDF, JPG ou PNG, 2 Mo maximum.',
                'constraints' => [
                    new File(
                        maxSize: '2M',
                        mimeTypes: ['application/pdf', 'image/jpeg', 'image/png'],
                        mimeTypesMessage: 'Formats acceptés : PDF, JPG ou PNG.',
                        maxSizeMessage: 'Le fichier ne doit pas dépasser 2 Mo.',
                    ),
                ],
            ])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $demande = new DemandeService();
            // Le propriétaire est toujours l'utilisateur connecté, jamais une valeur envoyée par le formulaire
            $demande->setClient($user);
            $demande->setService($service);

            $file = $form->get('justificatifFile')->getData();
            if ($file) {
                // Nom aléatoire, extension déduite du contenu réel, stockage hors du dossier public
                $filename = bin2hex(random_bytes(16)) . '.' . $file->guessExtension();
                $file->move($this->getParameter('justificatifs_directory'), $filename);
                $demande->setJustificatif($filename);
            }

            $entityManager->persist($demande);
            $entityManager->flush();

            $this->addFlash('success', 'Votre demande a bien été envoyée. Vous pouvez suivre son traitement ci-dessous.');
            return $this->redirectToRoute('app_demande_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('demande/new.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

    #[Route('/demandes/{id}/justificatif', name: 'app_demande_justificatif', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function justificatif(DemandeService $demande): Response
    {
        // Le Voter vérifie que la demande appartient bien à l'utilisateur connecté
        $this->denyAccessUnlessGranted(DemandeServiceVoter::VIEW, $demande);

        if (!$demande->getJustificatif()) {
            throw $this->createNotFoundException();
        }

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
