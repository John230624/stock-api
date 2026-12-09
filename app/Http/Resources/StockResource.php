<?php

namespace App\Http\Resources;

use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON du stock d'un article dans un magasin.
 *
 * @mixin Stock
 */
class StockResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'store' => StoreResource::make($this->whenLoaded('store')),
            'article' => ArticleResource::make($this->whenLoaded('article')),
            'quantity' => $this->quantity,
            'low_stock_threshold' => $this->low_stock_threshold,
            'is_low_stock' => $this->isBelowThreshold(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
