<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

#[IsGranted('ROLE_CLIENT')]
final class ProfilController extends AbstractController
{
    #[Route('/profil', name: 'app_profil', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        FormFactoryInterface $formFactory,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        Security $security,
        AuditLogger $audit
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        // ===== Formulaire 1 : informations personnelles (email et CIN non modifiables) =====
        $profilForm = $formFactory->createNamedBuilder('profil', FormType::class, $user)
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir votre nom.'),
                    new Length(min: 2, max: 100),
                    new Regex(pattern: "/^[\p{L} '\-]+$/u", message: 'Le nom contient des caractères non autorisés.'),
                ],
            ])
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir votre prénom.'),
                    new Length(min: 2, max: 100),
                    new Regex(pattern: "/^[\p{L} '\-]+$/u", message: 'Le prénom contient des caractères non autorisés.'),
                ],
            ])
            ->add('telephone', TelType::class, [
                'label' => 'Téléphone',
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir votre numéro de téléphone.'),
                    new Regex(pattern: '/^\+?\d{8,15}$/', message: 'Numéro de téléphone invalide.'),
                ],
            ])
            ->getForm();
        $profilForm->handleRequest($request);

        if ($profilForm->isSubmitted() && $profilForm->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Vos informations ont été mises à jour.');

            return $this->redirectToRoute('app_profil', [], Response::HTTP_SEE_OTHER);
        }

        // ===== Formulaire 2 : changement de mot de passe =====
        $passwordForm = $formFactory->createNamedBuilder('mot_de_passe', FormType::class)
            ->add('ancien', PasswordType::class, [
                'label' => 'Mot de passe actuel',
                'attr' => ['autocomplete' => 'current-password'],
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir votre mot de passe actuel.'),
                    new UserPassword(message: 'Mot de passe actuel incorrect.'),
                ],
            ])
            ->add('nouveau', RepeatedType::class, [
                'type' => PasswordType::class,
                'first_options' => ['label' => 'Nouveau mot de passe', 'attr' => ['autocomplete' => 'new-password']],
                'second_options' => ['label' => 'Confirmer le nouveau mot de passe', 'attr' => ['autocomplete' => 'new-password']],
                'invalid_message' => 'Les deux mots de passe ne correspondent pas.',
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir un nouveau mot de passe.'),
                    new Length(min: 8, max: 4096, minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.'),
                    new Regex(
                        pattern: '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z\d]).+$/',
                        message: 'Le mot de passe doit contenir une majuscule, une minuscule, un chiffre et un caractère spécial.'
                    ),
                ],
            ])
            ->getForm();
        $passwordForm->handleRequest($request);

        if ($passwordForm->isSubmitted() && $passwordForm->isValid()) {
            $nouveau = $passwordForm->get('nouveau')->getData();

            if ($passwordHasher->isPasswordValid($user, $nouveau)) {
                $passwordForm->get('nouveau')->addError(new FormError("Le nouveau mot de passe doit être différent de l'ancien."));
            } else {
                $user->setPassword($passwordHasher->hashPassword($user, $nouveau));
                $entityManager->flush();

                // Déconnexion : le client se reconnecte avec son nouveau mot de passe
                $audit->log('mot_de_passe_modifie');
                $security->logout(false);
                $this->addFlash('success', 'Votre mot de passe a été modifié. Veuillez vous reconnecter.');

                return $this->redirectToRoute('app_login', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('profil/index.html.twig', [
            'profilForm' => $profilForm,
            'passwordForm' => $passwordForm,
        ]);
    }
}
