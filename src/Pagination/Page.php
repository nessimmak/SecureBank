<?php

namespace App\Pagination;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * Une page de résultats : les éléments, le total et la position dans la liste.
 */
final class Page
{
    public const PAR_PAGE = 15;

    /**
     * @param list<object> $elements
     */
    private function __construct(
        public readonly array $elements,
        public readonly int $total,
        public readonly int $page,
        public readonly int $nbPages,
    ) {}

    public static function depuis(QueryBuilder $qb, int $page, int $parPage = self::PAR_PAGE): self
    {
        $total = count(new Paginator($qb->getQuery(), false));
        $nbPages = max(1, (int) ceil($total / $parPage));

        // Un numéro de page absurde (négatif, trop grand) est ramené dans les limites
        $page = min(max(1, $page), $nbPages);

        $qb->setFirstResult(($page - 1) * $parPage)->setMaxResults($parPage);

        return new self(
            iterator_to_array(new Paginator($qb->getQuery(), false), false),
            $total,
            $page,
            $nbPages,
        );
    }
}
