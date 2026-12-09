<?php

namespace App\Http\Requests\Stock;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valide le seuil d'alerte de stock bas d'un article dans un magasin.
 * Un seuil à 0 désactive l'alerte.
 */
class UpdateLowStockThresholdRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:'.StockRules::MAX_QUANTITY],
        ];
    }

    public function threshold(): int
    {
        return $this->integer('low_stock_threshold');
    }
}
