<?php

namespace App\Repository;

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
}
