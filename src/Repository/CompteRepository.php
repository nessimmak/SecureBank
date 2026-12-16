<?php

namespace App\Repository;

use Doctrine\ORM\QueryBuilder;
use App\Entity\Compte;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Compte>
 */
class CompteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Compte::class);
    }

//    /**
//     * @return Compte[] Returns an array of Compte objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('c.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Compte
//    {
//        return $this->createQueryBuilder('c')
//            ->andWhere('c.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
    /**
     * Retourne les comptes avec leur propriétaire, avec une recherche facultative.
     *
     * @return Compte[]
     */
    public function search(?string $search = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->innerJoin('c.client', 'u')
            ->addSelect('u')
            ->orderBy('c.id', 'DESC');

        if ($search) {
            $qb->andWhere('c.rib LIKE :s OR u.nom LIKE :s OR u.prenom LIKE :s OR u.cin LIKE :s')
                ->setParameter('s', '%' . $search . '%');
        }

        return $qb->getQuery()->getResult();
    }

    public function rechercheQueryBuilder(?string $search = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('c')
            ->innerJoin('c.client', 'u')
            ->addSelect('u')
            ->orderBy('c.id', 'DESC');

        if ($search) {
            $qb->andWhere('c.rib LIKE :s OR u.nom LIKE :s OR u.prenom LIKE :s OR u.cin LIKE :s')
                ->setParameter('s', '%' . $search . '%');
        }

        return $qb;
    }
}
