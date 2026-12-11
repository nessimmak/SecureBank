<?php

namespace App\Form;

use App\Entity\Service;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class ServiceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Contraintes de sécurité sur l'image : vrai fichier image, formats autorisés, taille max 2 Mo
        $imageConstraints = [
            new Image(
                maxSize: '2M',
                mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                mimeTypesMessage: 'Formats acceptés : JPG, PNG ou WEBP.',
                maxSizeMessage: "L'image ne doit pas dépasser 2 Mo.",
            ),
        ];
        // À la création, l'image est obligatoire
        if ($options['is_new']) {
            $imageConstraints[] = new NotNull(message: 'Veuillez choisir une image.');
        }

        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom du service',
                'constraints' => [new NotBlank(), new Length(max: 100)],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['rows' => 4],
                'constraints' => [new NotBlank(), new Length(max: 2000)],
            ])
            ->add('categorie', ChoiceType::class, [
                'label' => 'Catégorie',
                'choices' => [
                    'Cartes bancaires' => 'cartes',
                    'Chéquiers' => 'chequiers',
                    'Crédits' => 'credits',
                    'Épargne' => 'epargne',
                    'Autres' => 'autres',
                ],
                'placeholder' => '-- Choisir une catégorie --',
                'constraints' => [new NotBlank(message: 'Veuillez choisir une catégorie.')],
            ])
            ->add('frais', MoneyType::class, [
                'label' => 'Frais',
                'currency' => 'TND',
                'scale' => 3,
                'input' => 'string',
                'constraints' => [new NotBlank(), new PositiveOrZero(message: 'Les frais ne peuvent pas être négatifs.')],
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Image du service',
                // Champ non relié directement à l'entité : on enregistre seulement le nom du fichier
                'mapped' => false,
                'required' => $options['is_new'],
                'constraints' => $imageConstraints,
            ])
            ->add('isDisponible', CheckboxType::class, [
                'label' => 'Service disponible',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Service::class,
            'is_new' => false,
        ]);
        $resolver->setAllowedTypes('is_new', 'bool');
    }
}
