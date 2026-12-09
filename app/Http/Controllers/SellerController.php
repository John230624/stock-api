<?php

namespace App\Http\Controllers;

use App\Http\Requests\Seller\CreateSellerRequest;
use App\Http\Requests\Seller\ListSellersRequest;
use App\Http\Requests\Seller\UpdateSellerRequest;
use App\Http\Resources\SellerResource;
use App\Models\Seller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Gestion des vendeurs.
 *
 * Pas de suppression : un vendeur peut être l'auteur d'opérations de stock.
 * Pour retirer un vendeur, on le désactive (is_active = false) ; il ne peut alors plus vendre.
 */
class SellerController extends Controller
{
    /**
     * GET /api/sellers : liste paginée, filtrable par texte, magasin et statut.
     */
    public function index(ListSellersRequest $request): AnonymousResourceCollection
    {
        $sellers = Seller::query()
            ->with('store')
            ->search($request->search())
            ->when($request->storeId(), fn ($query, int $storeId) => $query->where('store_id', $storeId))
            ->when($request->isActive() !== null, fn ($query) => $query->where('is_active', $request->isActive()))
            ->orderBy('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return SellerResource::collection($sellers);
    }

    /**
     * POST /api/sellers
     */
    public function store(CreateSellerRequest $request): JsonResponse
    {
        $seller = Seller::query()->create($request->validated());

        return SellerResource::make($seller->load('store'))->response()->setStatusCode(201);
    }

    /**
     * GET /api/sellers/{seller}
     */
    public function show(Seller $seller): SellerResource
    {
        return SellerResource::make($seller->load('store'));
    }

    /**
     * PATCH /api/sellers/{seller}
     */
    public function update(UpdateSellerRequest $request, Seller $seller): SellerResource
    {
        $seller->update($request->validated());

        return SellerResource::make($seller->load('store'));
    }
}
