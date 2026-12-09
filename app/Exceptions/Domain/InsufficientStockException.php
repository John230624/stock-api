<?php

namespace App\Exceptions\Domain;

/**
 * Levée quand un magasin tente de sortir plus d'articles qu'il n'en a en stock
 * (vente ou transfert).
 */
final class InsufficientStockException extends BusinessRuleException
{
    public function __construct(
        public readonly int $storeId,
        public readonly int $articleId,
        public readonly int $requested,
        public readonly int $available,
    ) {
        parent::__construct(sprintf(
            'Stock insuffisant : %d demandé(s), %d disponible(s).',
            $requested,
            $available,
        ));
    }

    public function errorCode(): string
    {
        return 'INSUFFICIENT_STOCK';
    }

    /**
     * 409 Conflict : la requête entre en conflit avec l'état actuel du stock.
     * Elle pourra réussir plus tard, après un approvisionnement.
     */
    public function httpStatus(): int
    {
        return 409;
    }

    public function details(): array
    {
        return [
            'store_id' => $this->storeId,
            'article_id' => $this->articleId,
            'requested' => $this->requested,
            'available' => $this->available,
        ];
    }
}
