<?php

namespace App\Controller;

use App\Entity\Compte;
use App\Entity\Transaction;
use App\Entity\User;
use App\Repository\CompteRepository;
use App\Repository\TransactionRepository;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Constraints\Regex;

#[IsGranted('ROLE_CLIENT')]
final class VirementController extends AbstractController
{
    private const MONTANT_MAX = 10000;

    #[Route('/virement', name: 'app_virement_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        CompteRepository $compteRepository,
        TransactionRepository $transactionRepository,
        AuditLogger $audit
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createFormBuilder()
            ->add('source', EntityType::class, [
                'class' => Compte::class,
                'label' => 'Compte à débiter',
                'placeholder' => '-- Choisir un compte --',
                // Le formulaire ne propose (et n'accepte) que les comptes actifs de l'utilisateur connecté
                'query_builder' => fn(CompteRepository $r) => $r->createQueryBuilder('c')
                    ->andWhere('c.client = :user')
                    ->andWhere("c.statut = 'actif'")
                    ->setParameter('user', $user)
                    ->orderBy('c.id', 'ASC'),
                'choice_label' => fn(Compte $c) => ucfirst($c->getType()) . ' — ' . $c->getRib()
                    . ' (' . number_format((float) $c->getSolde(), 3, ',', ' ') . ' TND)',
                'constraints' => [new NotBlank(message: 'Veuillez choisir le compte à débiter.')],
            ])
            ->add('ribDestinataire', TextType::class, [
                'label' => 'RIB du bénéficiaire (20 chiffres)',
                'attr' => ['inputmode' => 'numeric', 'maxlength' => 20, 'autocomplete' => 'off'],
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir le RIB du bénéficiaire.'),
                    new Regex(pattern: '/^\d{20}$/', message: 'Le RIB doit contenir exactement 20 chiffres.'),
                ],
            ])
            ->add('montant', MoneyType::class, [
                'label' => 'Montant',
                'currency' => 'TND',
                'scale' => 3,
                'input' => 'string',
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir un montant.'),
                    new Range(
                        min: 0.001,
                        max: self::MONTANT_MAX,
                        notInRangeMessage: 'Le montant doit être compris entre {{ min }} et {{ max }} TND.',
                    ),
                ],
            ])
            ->add('motif', TextType::class, [
                'label' => 'Motif (facultatif)',
                'required' => false,
                'constraints' => [new Length(max: 255)],
            ])
            ->add('motDePasse', PasswordType::class, [
                'label' => 'Confirmez avec votre mot de passe',
                'attr' => ['autocomplete' => 'current-password'],
                'constraints' => [
                    new NotBlank(message: 'Veuillez confirmer avec votre mot de passe.'),
                    new UserPassword(message: 'Mot de passe incorrect.'),
                ],
            ])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            /** @var Compte $source */
            $source = $data['source'];

            // Deuxième vérification côté serveur : le compte doit appartenir à l'utilisateur connecté
            if ($source->getClient()?->getId() !== $user->getId() || $source->getStatut() !== 'actif') {
                throw $this->createAccessDeniedException();
            }

            $destination = $compteRepository->findOneBy(['rib' => $data['ribDestinataire']]);

            if (!$destination || $destination->getStatut() !== 'actif' || $destination->getId() === $source->getId()) {
                // Message unique : on ne révèle pas si le RIB existe
                $form->get('ribDestinataire')->addError(new FormError('RIB invalide ou compte indisponible.'));
            } else {
                $montant = $this->versMillimes($data['montant']);
                $reserve = $this->versMillimes($transactionRepository->sommeSortantesEnAttente($source));
                $disponible = $this->versMillimes($source->getSolde()) - $reserve;

                if ($montant > $disponible) {
                    $form->get('montant')->addError(new FormError(
                        'Solde disponible insuffisant : ' . number_format(max(0, $disponible) / 1000, 3, ',', ' ')
                            . ' TND (virements en attente déduits).'
                    ));
                } else {
                    $transaction = new Transaction();
                    $transaction->setType('virement');
                    $transaction->setMontant(number_format($montant / 1000, 3, '.', ''));
                    $transaction->setMotif(trim((string) $data['motif']) ?: null);
                    $transaction->setCompteSource($source);
                    $transaction->setCompteDestination($destination);

                    $entityManager->persist($transaction);
                    $entityManager->flush();
                    $audit->log(
                        'virement_demande',
                        $transaction->getReference() . ' — ' . $transaction->getMontant() . ' TND vers …' . substr($destination->getRib(), -6),
                    );

                    $this->addFlash('success', 'Votre virement ' . $transaction->getReference() . ' a été enregistré. Il sera exécuté après validation par la banque.');

                    return $this->redirectToRoute('app_mes_comptes_show', ['id' => $source->getId()], Response::HTTP_SEE_OTHER);
                }
            }
        }

        return $this->render('virement/new.html.twig', [
            'form' => $form,
            'plafond' => self::MONTANT_MAX,
        ]);
    }

    private function versMillimes(string $montant): int
    {
        return (int) round(((float) $montant) * 1000);
    }
}
