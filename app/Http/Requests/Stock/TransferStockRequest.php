<?php

namespace App\Http\Requests\Stock;

use App\Data\TransferStockData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valide la forme d'une demande de transfert entre deux magasins.
 */
class TransferStockRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source_store_id' => ['required', 'integer', 'exists:stores,id'],
            'destination_store_id' => ['required', 'integer', 'exists:stores,id', 'different:source_store_id'],
            'article_id' => ['required', 'integer', 'exists:articles,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.StockRules::MAX_QUANTITY],
            'seller_id' => ['nullable', 'integer', 'exists:sellers,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Convertit la requête validée en objet de données pour la couche métier.
     */
    public function toData(): TransferStockData
    {
        return new TransferStockData(
            sourceStoreId: $this->integer('source_store_id'),
            destinationStoreId: $this->integer('destination_store_id'),
            articleId: $this->integer('article_id'),
            quantity: $this->integer('quantity'),
            sellerId: $this->filled('seller_id') ? $this->integer('seller_id') : null,
            reason: $this->validated('reason'),
        );
    }
}
