<?php

namespace App\Http\Controllers;

use App\Http\Requests\Stock\ListMovementsRequest;
use App\Http\Resources\StockMovementResource;
use App\Models\Article;
use App\Models\StockMovement;
use App\Models\Store;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Historique des mouvements de stock.
 */
class StockMovementController extends Controller
{
    /**
     * GET /api/stores/{store}/articles/{article}/movements
     *
     * Chaque mouvement inclut son opération (type, motif, vendeur, date) : l'historique
     * répond ainsi à « quoi, où, combien, par qui, quand » sans requête supplémentaire.
     */
    public function index(ListMovementsRequest $request, Store $store, Article $article): AnonymousResourceCollection
    {
        $movements = StockMovement::query()
            ->with('operation.seller')
            ->forStoreArticle($store->id, $article->id)
            ->ofType($request->movementType())
            ->fromOperationType($request->operationType())
            ->createdBetween($request->periodStart(), $request->periodEnd())
            // L'identifiant auto-incrémenté reflète l'ordre réel d'écriture, même quand
            // plusieurs mouvements partagent la même seconde dans created_at.
            ->orderBy('id', $request->order())
            ->paginate($request->perPage())
            ->withQueryString();

        return StockMovementResource::collection($movements);
    }
}
