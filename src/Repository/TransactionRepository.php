<?php

namespace App\Repository;

use Doctrine\ORM\QueryBuilder;
use App\Entity\Compte;
use Doctrine\ORM\Tools\Pagination\Paginator;
use App\Entity\Transaction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Transaction>
 */
class TransactionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Transaction::class);
    }

//    /**
//     * @return Transaction[] Returns an array of Transaction objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('t')
//            ->andWhere('t.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('t.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Transaction
//    {
//        return $this->createQueryBuilder('t')
//            ->andWhere('t.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
    /**
     * Retourne les transactions avec leurs comptes, filtrées par statut et/ou type.
     *
     * @return Transaction[]
     */
    public function search(?string $statut = null, ?string $type = null): array
    {
        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.compteSource', 'cs')->addSelect('cs')
            ->leftJoin('t.compteDestination', 'cd')->addSelect('cd')
            ->orderBy('t.dateTransaction', 'DESC');

        if ($statut) {
            $qb->andWhere('t.statut = :statut')->setParameter('statut', $statut);
        }
        if ($type) {
            $qb->andWhere('t.type = :type')->setParameter('type', $type);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Historique d'un compte (transactions émises et reçues), filtré et paginé.
     *
     * @param array{type?: ?string, dateDebut?: ?\DateTimeImmutable, dateFin?: ?\DateTimeImmutable, montantMin?: ?string, montantMax?: ?string} $filtres
     */
    public function findHistorique(Compte $compte, array $filtres, int $page = 1, int $limit = 10): Paginator
    {
        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.compteSource', 'cs')->addSelect('cs')
            ->leftJoin('t.compteDestination', 'cd')->addSelect('cd')
            ->andWhere('t.compteSource = :compte OR t.compteDestination = :compte')
            ->setParameter('compte', $compte)
            ->orderBy('t.dateTransaction', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        if (!empty($filtres['type'])) {
            $qb->andWhere('t.type = :type')->setParameter('type', $filtres['type']);
        }
        if (!empty($filtres['dateDebut'])) {
            $qb->andWhere('t.dateTransaction >= :dateDebut')
                ->setParameter('dateDebut', $filtres['dateDebut']->setTime(0, 0));
        }
        if (!empty($filtres['dateFin'])) {
            // Jusqu'à la fin de la journée choisie
            $qb->andWhere('t.dateTransaction < :dateFin')
                ->setParameter('dateFin', $filtres['dateFin']->setTime(0, 0)->modify('+1 day'));
        }
        if (!empty($filtres['montantMin'])) {
            $qb->andWhere('t.montant >= :montantMin')->setParameter('montantMin', $filtres['montantMin']);
        }
        if (!empty($filtres['montantMax'])) {
            $qb->andWhere('t.montant <= :montantMax')->setParameter('montantMax', $filtres['montantMax']);
        }

        return new Paginator($qb->getQuery(), false);
    }

    /**
     * Somme des virements sortants encore en attente d'un compte (montant déjà « réservé »).
     */
    public function sommeSortantesEnAttente(Compte $compte): string
    {
        $somme = $this->createQueryBuilder('t')
            ->select('COALESCE(SUM(t.montant), 0)')
            ->andWhere('t.compteSource = :compte')
            ->andWhere("t.statut = 'en_attente'")
            ->setParameter('compte', $compte)
            ->getQuery()
            ->getSingleScalarResult();

        return (string) $somme;
    }

    public function rechercheQueryBuilder(?string $statut = null, ?string $type = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('t')
            ->leftJoin('t.compteSource', 'cs')->addSelect('cs')
            ->leftJoin('t.compteDestination', 'cd')->addSelect('cd')
            ->orderBy('t.dateTransaction', 'DESC');

        if ($statut) {
            $qb->andWhere('t.statut = :statut')->setParameter('statut', $statut);
        }
        if ($type) {
            $qb->andWhere('t.type = :type')->setParameter('type', $type);
        }

        return $qb;
    }
}
