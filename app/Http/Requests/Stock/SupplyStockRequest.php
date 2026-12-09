<?php

namespace App\Http\Requests\Stock;

use App\Data\SupplyStockData;
use App\Http\Requests\Concerns\IdentifiesSeller;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valide la forme d'une demande d'approvisionnement.
 *
 * Seule la forme est contrôlée ici (types, existence des entités).
 * Les règles métier (vendeur autorisé…) sont vérifiées par le StockService.
 */
class SupplyStockRequest extends FormRequest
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
    public function toData(): SupplyStockData
    {
        return new SupplyStockData(
            storeId: $this->integer('store_id'),
            articleId: $this->integer('article_id'),
            quantity: $this->integer('quantity'),
            sellerId: $this->authenticatedSellerId(),
            reason: $this->validated('reason'),
        );
    }
}
