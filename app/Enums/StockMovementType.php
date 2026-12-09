<?php

namespace App\Enums;

/**
 * Sens d'un mouvement de stock pour un couple magasin / article.
 */
enum StockMovementType: string
{
    /** Entrée en stock : la quantité augmente. */
    case IN = 'in';

    /** Sortie de stock : la quantité diminue. */
    case OUT = 'out';
}
