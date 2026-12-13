<?php

namespace App\Form;

use App\Entity\Compte;
use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;

class CompteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('client', EntityType::class, [
                'class' => User::class,
                'label' => 'Titulaire du compte',
                'placeholder' => '-- Choisir un client --',
                // Seuls les clients actifs peuvent recevoir un compte (ni les admins, ni les clients bloqués)
                'query_builder' => fn(UserRepository $r) => $r->createQueryBuilder('u')
                    ->andWhere('u.roles LIKE :role')
                    ->andWhere('u.isActivate = true')
                    ->setParameter('role', '%"ROLE_CLIENT"%')
                    ->orderBy('u.nom', 'ASC'),
                'choice_label' => fn(User $u) => $u->getPrenom() . ' ' . $u->getNom() . ' (CIN ' . $u->getCin() . ')',
                // Le titulaire ne peut plus être changé après la création
                'disabled' => !$options['is_new'],
                'constraints' => [new NotBlank(message: 'Veuillez choisir un client.')],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Type de compte',
                'choices' => [
                    'Compte courant' => 'courant',
                    'Compte épargne' => 'epargne',
                ],
                'constraints' => [new NotBlank()],
            ])
        ;

        if ($options['is_new']) {
            // À la création : dépôt initial facultatif (il génère une vraie transaction)
            $builder->add('depotInitial', MoneyType::class, [
                'label' => 'Dépôt initial (facultatif)',
                'currency' => 'TND',
                'scale' => 3,
                'input' => 'string',
                'mapped' => false,
                'required' => false,
                'constraints' => [new Range(min: 0, max: 10000000, notInRangeMessage: 'Le dépôt doit être compris entre 0 et 10 000 000 TND.')],
            ]);
        } else {
            // À la modification : l'admin peut suspendre ou réactiver le compte (la clôture a sa propre action)
            $builder->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Actif' => 'actif',
                    'Suspendu' => 'suspendu',
                ],
                'constraints' => [new NotBlank()],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Compte::class,
            'is_new' => false,
        ]);
        $resolver->setAllowedTypes('is_new', 'bool');
    }
}
