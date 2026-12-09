<?php

namespace App\Http\Controllers;

use App\Http\Requests\Stock\ListStoreStocksRequest;
use App\Http\Requests\Stock\UpdateLowStockThresholdRequest;
use App\Http\Resources\StockResource;
use App\Models\Article;
use App\Models\Store;
use App\Services\StockService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Consultation du stock d'un magasin et réglage des seuils d'alerte.
 */
class StoreStockController extends Controller
{
    /**
     * GET /api/stores/{store}/stocks
     *
     * Liste paginée des articles présents dans le stock du magasin. Un article jamais
     * approvisionné n'y figure pas (aucune ligne de stock), sauf si un seuil lui a été fixé.
     */
    public function index(ListStoreStocksRequest $request, Store $store): AnonymousResourceCollection
    {
        $stocks = $store->stocks()
            ->with('article')
            ->whereArticleMatches($request->search())
            ->when($request->onlyLowStock(), fn ($query) => $query->belowThreshold())
            ->orderBy('article_id')
            ->paginate($request->perPage())
            ->withQueryString();

        return StockResource::collection($stocks);
    }

    /**
     * PUT /api/stores/{store}/articles/{article}/low-stock-threshold
     */
    public function updateThreshold(
        UpdateLowStockThresholdRequest $request,
        Store $store,
        Article $article,
        StockService $stockService,
    ): StockResource {
        $stock = $stockService->setLowStockThreshold($store->id, $article->id, $request->threshold());

        return StockResource::make($stock);
    }
}
