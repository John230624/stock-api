<?php

use App\Http\Controllers\StockOperationController;
use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes de l'API (préfixe /api)
|--------------------------------------------------------------------------
*/

// Référentiel. Pas de suppression : ces entités sont référencées par l'historique du stock.
Route::apiResource('stores', StoreController::class)->except('destroy');

// Opérations sur le stock
Route::prefix('stock-operations')
    ->controller(StockOperationController::class)
    ->name('stock-operations.')
    ->group(function (): void {
        Route::post('supply', 'supply')->name('supply');
        Route::post('sale', 'sell')->name('sale');
        Route::post('transfer', 'transfer')->name('transfer');
        Route::get('{operation}', 'show')->name('show');
    });
