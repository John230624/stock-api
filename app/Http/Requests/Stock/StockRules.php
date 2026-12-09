<?php

namespace App\Http\Requests\Stock;

/**
 * Constantes de validation partagées par les requêtes d'opérations de stock.
 */
final class StockRules
{
    /**
     * Quantité maximale par opération. Elle protège la colonne entière contre un
     * dépassement et bloque les saisies aberrantes.
     */
    public const int MAX_QUANTITY = 1_000_000;
}
