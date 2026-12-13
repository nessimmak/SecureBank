<?php

namespace App\Repository;

use App\Entity\Service;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Service>
 */
class ServiceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Service::class);
    }

//    /**
//     * @return Service[] Returns an array of Service objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('s.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Service
//    {
//        return $this->createQueryBuilder('s')
//            ->andWhere('s.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }

    /**
     * Catalogue public : uniquement les services disponibles, avec recherche, catégorie et tri.
     *
     * @return Service[]
     */
    public function findCatalogue(?string $q = null, ?string $categorie = null, string $tri = 'nom'): array
    {
        $qb = $this->createQueryBuilder('s')
            ->andWhere('s.isDisponible = true');

        if ($q) {
            $qb->andWhere('s.nom LIKE :q OR s.description LIKE :q')
                ->setParameter('q', '%' . $q . '%');
        }
        if ($categorie) {
            $qb->andWhere('s.categorie = :categorie')
                ->setParameter('categorie', $categorie);
        }

        // Le tri passe par une liste autorisée : la valeur de l'adresse n'est jamais placée dans la requête
        match ($tri) {
            'frais_asc' => $qb->orderBy('s.frais', 'ASC'),
            'frais_desc' => $qb->orderBy('s.frais', 'DESC'),
            default => $qb->orderBy('s.nom', 'ASC'),
        };

        return $qb->getQuery()->getResult();
    }
}
