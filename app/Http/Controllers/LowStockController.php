<?php

namespace App\Http\Controllers;

use App\Http\Requests\Stock\ListLowStocksRequest;
use App\Http\Resources\StockResource;
use App\Models\Stock;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Alertes de stock bas, tous magasins confondus.
 */
class LowStockController extends Controller
{
    /**
     * GET /api/stocks/low
     *
     * Liste les stocks strictement sous leur seuil d'alerte, du manque le plus
     * important au plus faible. Filtrable par magasin et par article.
     */
    public function __invoke(ListLowStocksRequest $request): AnonymousResourceCollection
    {
        $stocks = Stock::query()
            ->with(['store', 'article'])
            ->belowThreshold()
            ->when($request->storeId(), fn ($query, int $storeId) => $query->where('store_id', $storeId))
            ->when($request->articleId(), fn ($query, int $articleId) => $query->where('article_id', $articleId))
            ->orderByShortage()
            ->paginate($request->perPage())
            ->withQueryString();

        return StockResource::collection($stocks);
    }
}
