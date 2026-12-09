<?php

namespace App\Http\Resources;

use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Représentation JSON d'un mouvement de stock.
 *
 * L'opération parente n'est incluse que si elle a été chargée, par exemple
 * pour l'historique d'un article, où elle apporte le type et le vendeur.
 *
 * @mixin StockMovement
 */
class StockMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'operation_id' => $this->operation_id,
            'operation' => StockOperationResource::make($this->whenLoaded('operation')),
            'store_id' => $this->store_id,
            'article_id' => $this->article_id,
            'type' => $this->type,
            'quantity' => $this->quantity,
            'stock_after' => $this->stock_after,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
