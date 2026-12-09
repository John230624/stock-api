<?php

namespace App\Http\Controllers;

use App\Http\Requests\Stock\SellStockRequest;
use App\Http\Requests\Stock\SupplyStockRequest;
use App\Http\Requests\Stock\TransferStockRequest;
use App\Http\Resources\StockOperationResource;
use App\Models\StockOperation;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;

/**
 * Opérations sur le stock : consultation et création.
 *
 * Le contrôleur reste volontairement mince : la FormRequest valide l'entrée,
 * le StockService applique les règles métier, la Resource met en forme la réponse.
 * Les refus métier remontent sous forme d'exceptions, rendues par ApiExceptionRenderer.
 */
class StockOperationController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    /**
     * GET /api/stock-operations/{operation}
     *
     * Détail d'une opération, avec tous ses mouvements. Utile depuis l'historique
     * d'un article pour retrouver, par exemple, l'autre magasin d'un transfert.
     */
    public function show(StockOperation $operation): StockOperationResource
    {
        return StockOperationResource::make($operation->load(['seller', 'movements']));
    }

    /**
     * POST /api/stock-operations/supply
     */
    public function supply(SupplyStockRequest $request): JsonResponse
    {
        $operation = $this->stock->supply($request->toData());

        return StockOperationResource::make($operation)->response()->setStatusCode(201);
    }

    /**
     * POST /api/stock-operations/sale
     */
    public function sell(SellStockRequest $request): JsonResponse
    {
        $operation = $this->stock->sell($request->toData());

        return StockOperationResource::make($operation)->response()->setStatusCode(201);
    }

    /**
     * POST /api/stock-operations/transfer
     */
    public function transfer(TransferStockRequest $request): JsonResponse
    {
        $operation = $this->stock->transfer($request->toData());

        return StockOperationResource::make($operation)->response()->setStatusCode(201);
    }
}
