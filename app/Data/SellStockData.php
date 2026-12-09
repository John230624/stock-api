<?php

namespace App\Data;

/**
 * Données d'une vente, indépendantes de la couche HTTP.
 */
final readonly class SellStockData
{
    /**
     * @param  int  $quantity  Quantité vendue, strictement positive.
     * @param  int  $sellerId  Vendeur qui réalise la vente, obligatoire.
     */
    public function __construct(
        public int $storeId,
        public int $articleId,
        public int $quantity,
        public int $sellerId,
        public ?string $reason = null,
    ) {}
}
