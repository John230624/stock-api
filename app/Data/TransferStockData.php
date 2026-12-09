<?php

namespace App\Data;

/**
 * Données d'un transfert entre deux magasins, indépendantes de la couche HTTP.
 */
final readonly class TransferStockData
{
    /**
     * @param  int  $quantity  Quantité transférée, strictement positive.
     * @param  int|null  $sellerId  Vendeur du magasin source qui initie le transfert, facultatif.
     */
    public function __construct(
        public int $sourceStoreId,
        public int $destinationStoreId,
        public int $articleId,
        public int $quantity,
        public ?int $sellerId = null,
        public ?string $reason = null,
    ) {}
}
