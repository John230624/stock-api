<?php

namespace App\Data;

/**
 * Données d'un approvisionnement, indépendantes de la couche HTTP.
 */
final readonly class SupplyStockData
{
    /**
     * @param  int  $quantity  Quantité entrante, strictement positive.
     * @param  int|null  $sellerId  Vendeur qui réceptionne, facultatif.
     */
    public function __construct(
        public int $storeId,
        public int $articleId,
        public int $quantity,
        public ?int $sellerId = null,
        public ?string $reason = null,
    ) {}
}
