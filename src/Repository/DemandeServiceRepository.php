<?php

namespace App\Repository;

use Doctrine\ORM\QueryBuilder;
use App\Entity\DemandeService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DemandeService>
 */
class DemandeServiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DemandeService::class);
    }

//    /**
//     * @return DemandeService[] Returns an array of DemandeService objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('d')
//            ->andWhere('d.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('d.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?DemandeService
//    {
//        return $this->createQueryBuilder('d')
//            ->andWhere('d.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }

    /**
     * Retourne les demandes avec leur client et leur service, filtrées par statut si demandé.
     *
     * @return DemandeService[]
     */
    public function findByStatut(?string $statut = null): array
    {
        $qb = $this->createQueryBuilder('d')
            ->innerJoin('d.client', 'u')->addSelect('u')
            ->innerJoin('d.service', 's')->addSelect('s')
            ->orderBy('d.dateDemande', 'DESC');

        if ($statut) {
            $qb->andWhere('d.statut = :statut')
                ->setParameter('statut', $statut);
        }

        return $qb->getQuery()->getResult();
    }

    public function parStatutQueryBuilder(?string $statut = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('d')
            ->innerJoin('d.client', 'u')->addSelect('u')
            ->innerJoin('d.service', 's')->addSelect('s')
            ->orderBy('d.dateDemande', 'DESC');

        if ($statut) {
            $qb->andWhere('d.statut = :statut')
                ->setParameter('statut', $statut);
        }

        return $qb;
    }
}
