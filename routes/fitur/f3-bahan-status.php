<?php

/*
| F3 Manajemen Batch, Produksi, dan Status Pesanan — bagian Alfarizzi Ramaputra
| UC-10 bahan, resep, daftar belanja; UC-11 status pesanan; UC-12 lacak pesanan
*/

use App\Http\Controllers\IngredientController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

// --- Pelanggan ---
Route::get('/lacak-pesanan', [TrackingController::class, 'trackingForm'])->name('customer.tracking');

// --- Staf ---
Route::middleware(['auth', 'role:staf'])
    ->prefix('staf')
    ->name('staff.')
    ->group(function () {
        Route::get('/bahan-baku', [IngredientController::class, 'index'])->name('ingredients');
        Route::post('/bahan-baku', [IngredientController::class, 'storeIngredient'])->name('ingredients.store');
        Route::put('/bahan-baku/{ingredient}/stok', [IngredientController::class, 'updateIngredientStock'])->name('ingredients.stock');
        Route::post('/resep', [IngredientController::class, 'storeRecipe'])->name('recipes.store');

        Route::get('/pesanan', [OrderStatusController::class, 'orders'])->name('orders');
        Route::put('/pesanan/{order}/status', [OrderStatusController::class, 'updateOrderStatus'])->name('orders.status');
    });
