<?php

namespace App\Http\Controllers;

use App\Http\Requests\Store\CreateStoreRequest;
use App\Http\Requests\Store\ListStoresRequest;
use App\Http\Requests\Store\UpdateStoreRequest;
use App\Http\Resources\StoreResource;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Gestion des magasins.
 *
 * Pas de suppression : un magasin est référencé par l'historique du stock,
 * qui doit rester complet (voir README, section « Mes choix »).
 */
class StoreController extends Controller
{
    /**
     * GET /api/stores : liste paginée, filtrable par texte (code ou nom).
     */
    public function index(ListStoresRequest $request): AnonymousResourceCollection
    {
        $stores = Store::query()
            ->search($request->search())
            ->orderBy('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return StoreResource::collection($stores);
    }

    /**
     * POST /api/stores
     */
    public function store(CreateStoreRequest $request): JsonResponse
    {
        $store = Store::query()->create($request->validated());

        return StoreResource::make($store)->response()->setStatusCode(201);
    }

    /**
     * GET /api/stores/{store}
     */
    public function show(Store $store): StoreResource
    {
        return StoreResource::make($store);
    }

    /**
     * PATCH /api/stores/{store}
     */
    public function update(UpdateStoreRequest $request, Store $store): StoreResource
    {
        $store->update($request->validated());

        return StoreResource::make($store);
    }
}
