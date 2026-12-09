<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LowStockController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StockOperationController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\StoreStockController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes de l'API (préfixe /api)
|--------------------------------------------------------------------------
|
| Toutes les routes exigent un jeton de vendeur (en-tête « Authorization: Bearer … »),
| sauf la connexion. Sans jeton valide : 401 UNAUTHENTICATED.
|
*/

// Connexion : limitée à 6 tentatives par minute et par adresse IP, contre la force brute.
Route::post('auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:6,1')
    ->name('auth.login');

Route::middleware('auth:sanctum')->group(function (): void {
    // Session du vendeur connecté
    Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
    Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

    // Référentiel. Pas de suppression : ces entités sont référencées par l'historique du stock.
    Route::apiResource('stores', StoreController::class)->except('destroy');
    Route::apiResource('sellers', SellerController::class)->except('destroy');
    Route::apiResource('articles', ArticleController::class)->except('destroy');

    // Consultation du stock
    Route::get('stores/{store}/stocks', [StoreStockController::class, 'index'])
        ->name('stores.stocks.index');
    Route::put('stores/{store}/articles/{article}/low-stock-threshold', [StoreStockController::class, 'updateThreshold'])
        ->name('stores.articles.low-stock-threshold.update');
    Route::get('stores/{store}/articles/{article}/movements', [StockMovementController::class, 'index'])
        ->name('stores.articles.movements.index');
    Route::get('stocks/low', LowStockController::class)
        ->name('stocks.low');

    // Opérations sur le stock : le vendeur est celui du jeton, jamais un champ de la requête.
    Route::prefix('stock-operations')
        ->controller(StockOperationController::class)
        ->name('stock-operations.')
        ->group(function (): void {
            Route::post('supply', 'supply')->name('supply');
            Route::post('sale', 'sell')->name('sale');
            Route::post('transfer', 'transfer')->name('transfer');
            Route::get('{operation}', 'show')->name('show');
        });
});
