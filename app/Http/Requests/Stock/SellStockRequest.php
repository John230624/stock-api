<?php

namespace App\Http\Requests\Stock;

use App\Data\SellStockData;
use App\Http\Requests\Concerns\IdentifiesSeller;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valide la forme d'une demande de vente.
 *
 * L'appartenance du vendeur au magasin et la disponibilité du stock sont des règles
 * métier : elles sont vérifiées par le StockService, dans la transaction.
 */
class SellStockRequest extends FormRequest
{
    use IdentifiesSeller;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'article_id' => ['required', 'integer', 'exists:articles,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.StockRules::MAX_QUANTITY],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Convertit la requête validée en objet de données pour la couche métier.
     */
    public function toData(): SellStockData
    {
        return new SellStockData(
            storeId: $this->integer('store_id'),
            articleId: $this->integer('article_id'),
            quantity: $this->integer('quantity'),
            sellerId: $this->authenticatedSellerId(),
            reason: $this->validated('reason'),
        );
    }
}
