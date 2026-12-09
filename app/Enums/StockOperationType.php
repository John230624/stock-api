<?php

namespace App\Enums;

/**
 * Nature d'une opération métier sur le stock.
 *
 * Une opération regroupe un ou plusieurs mouvements de stock :
 * - SUPPLY   : approvisionnement, un mouvement entrant ;
 * - SALE     : vente, un mouvement sortant ;
 * - TRANSFER : transfert entre deux magasins, un mouvement sortant (magasin source)
 *              et un mouvement entrant (magasin destination).
 */
enum StockOperationType: string
{
    case SUPPLY = 'supply';
    case SALE = 'sale';
    case TRANSFER = 'transfer';
}
