<?php

namespace App\Service;

use App\Entity\Compte;
use App\Entity\DemandeService;
use App\Entity\Transaction;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Calcule les indicateurs et les données des graphiques du tableau de bord administrateur.
 * Toutes les requêtes passent par Doctrine (requêtes préparées) et aucune donnée saisie
 * par un utilisateur n'intervient dans ces calculs.
 */
final class StatsService
{
    public function __construct(private readonly EntityManagerInterface $entityManager) {}

    /**
     * @return array<string, mixed>
     */
    public function tableauDeBord(): array
    {
        $comptes = $this->entityManager->createQueryBuilder()
            ->select('COUNT(c.id) AS nb, COALESCE(SUM(c.solde), 0) AS total')
            ->from(Compte::class, 'c')
            ->where("c.statut = 'actif'")
            ->getQuery()
            ->getSingleResult();

        $statuts = $this->statutsDemandes();

        return [
            'nbClients' => $this->compter(User::class, 'u', 'u.roles LIKE :role', ['role' => '%"ROLE_CLIENT"%']),
            'nbClientsBloques' => $this->compter(
                User::class,
                'u',
                'u.roles LIKE :role AND u.isActivate = false',
                ['role' => '%"ROLE_CLIENT"%'],
            ),
            'nbComptes' => (int) $comptes['nb'],
            'soldeTotal' => (string) $comptes['total'],
            'nbDemandesEnAttente' => $statuts['en_attente'],
            'nbDemandes' => array_sum($statuts),
            'nbTransactionsEnAttente' => $this->compter(Transaction::class, 't', "t.statut = 'en_attente'"),
            'volume' => $this->volumeParMois(6),
            'services' => $this->servicesLesPlusDemandes(5),
            'typesComptes' => $this->typesDeComptes(),
            'statutsDemandes' => [
                'labels' => ['En attente', 'Acceptées', 'Refusées'],
                'data' => array_values($statuts),
            ],
            'tauxAcceptation' => $this->tauxAcceptation($statuts),
        ];
    }

    /**
     * @param array<string, mixed> $parametres
     */
    private function compter(string $entite, string $alias, ?string $condition = null, array $parametres = []): int
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->select(sprintf('COUNT(%s.id)', $alias))
            ->from($entite, $alias);

        if ($condition !== null) {
            $qb->where($condition);
            foreach ($parametres as $nom => $valeur) {
                $qb->setParameter($nom, $valeur);
            }
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Montant total des transactions validées, mois par mois.
     *
     * @return array{labels: list<string>, data: list<float>}
     */
    private function volumeParMois(int $nbMois): array
    {
        $debut = (new \DateTimeImmutable('first day of this month'))
            ->setTime(0, 0)
            ->modify('-' . ($nbMois - 1) . ' months');

        $lignes = $this->entityManager->createQueryBuilder()
            ->select('t.dateTransaction AS d, t.montant AS m')
            ->from(Transaction::class, 't')
            ->andWhere("t.statut = 'validee'")
            ->andWhere('t.dateTransaction >= :debut')
            ->setParameter('debut', $debut)
            ->getQuery()
            ->getResult();

        $mois = [];
        $labels = [];
        for ($i = 0; $i < $nbMois; $i++) {
            $date = $debut->modify('+' . $i . ' months');
            $mois[$date->format('Y-m')] = 0.0;
            $labels[] = $date->format('m/Y');
        }

        foreach ($lignes as $ligne) {
            $cle = $ligne['d']->format('Y-m');
            if (isset($mois[$cle])) {
                $mois[$cle] += (float) $ligne['m'];
            }
        }

        return [
            'labels' => $labels,
            'data' => array_map(static fn(float $v): float => round($v, 3), array_values($mois)),
        ];
    }

    /**
     * @return array{labels: list<string>, data: list<int>}
     */
    private function servicesLesPlusDemandes(int $limite): array
    {
        $lignes = $this->entityManager->createQueryBuilder()
            ->select('s.nom AS nom, COUNT(d.id) AS nb')
            ->from(DemandeService::class, 'd')
            ->innerJoin('d.service', 's')
            ->groupBy('s.id')
            ->addGroupBy('s.nom')
            ->orderBy('nb', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();

        return [
            'labels' => array_map(static fn(array $l): string => (string) $l['nom'], $lignes),
            'data' => array_map(static fn(array $l): int => (int) $l['nb'], $lignes),
        ];
    }

    /**
     * Répartition des comptes non clôturés par type.
     *
     * @return array{labels: list<string>, data: list<int>}
     */
    private function typesDeComptes(): array
    {
        $lignes = $this->entityManager->createQueryBuilder()
            ->select('c.type AS type, COUNT(c.id) AS nb')
            ->from(Compte::class, 'c')
            ->where("c.statut != 'cloture'")
            ->groupBy('c.type')
            ->orderBy('c.type', 'ASC')
            ->getQuery()
            ->getResult();

        $noms = ['courant' => 'Courant', 'epargne' => 'Épargne'];

        return [
            'labels' => array_map(static fn(array $l): string => $noms[$l['type']] ?? ucfirst((string) $l['type']), $lignes),
            'data' => array_map(static fn(array $l): int => (int) $l['nb'], $lignes),
        ];
    }

    /**
     * @return array{en_attente: int, acceptee: int, refusee: int}
     */
    private function statutsDemandes(): array
    {
        $lignes = $this->entityManager->createQueryBuilder()
            ->select('d.statut AS statut, COUNT(d.id) AS nb')
            ->from(DemandeService::class, 'd')
            ->groupBy('d.statut')
            ->getQuery()
            ->getResult();

        $statuts = ['en_attente' => 0, 'acceptee' => 0, 'refusee' => 0];
        foreach ($lignes as $ligne) {
            if (isset($statuts[$ligne['statut']])) {
                $statuts[$ligne['statut']] = (int) $ligne['nb'];
            }
        }

        return $statuts;
    }

    /**
     * Part des demandes acceptées parmi les demandes traitées (null s'il n'y en a pas encore).
     *
     * @param array{en_attente: int, acceptee: int, refusee: int} $statuts
     */
    private function tauxAcceptation(array $statuts): ?int
    {
        $traitees = $statuts['acceptee'] + $statuts['refusee'];

        return $traitees > 0 ? (int) round($statuts['acceptee'] / $traitees * 100) : null;
    }
}
