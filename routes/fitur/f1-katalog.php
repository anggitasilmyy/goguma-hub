<?php

/*
| F1 Katalog dan Pre-order Batch — Silmy Kaffa Anggita
| UC-01 sampai UC-04
*/

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DeliveryAreaController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// --- Pelanggan ---
Route::get('/', [CatalogController::class, 'index'])->name('customer.catalog');
Route::get('/produk/{slug}', [CatalogController::class, 'showProduct'])->name('customer.product.show');

Route::post('/keranjang/tambah', [CatalogController::class, 'addToCart'])->name('customer.cart.add');
Route::delete('/keranjang/{productId}', [CatalogController::class, 'removeCartItem'])->name('customer.cart.remove');

Route::get('/checkout', [CatalogController::class, 'checkoutForm'])->name('customer.checkout');
Route::post('/checkout', [CatalogController::class, 'processCheckout'])->name('customer.checkout.store');

// --- Staf ---
Route::middleware(['auth', 'role:staf'])
    ->prefix('staf')
    ->name('staff.')
    ->group(function () {
        Route::get('/produk', [ProductController::class, 'products'])->name('products');
        Route::post('/produk', [ProductController::class, 'storeProduct'])->name('products.store');
        Route::put('/produk/{product}', [ProductController::class, 'updateProduct'])->name('products.update');
        Route::delete('/produk/{product}', [ProductController::class, 'destroyProduct'])->name('products.destroy');

        Route::get('/pengiriman', [DeliveryAreaController::class, 'deliveryAreas'])->name('delivery-areas');
        Route::post('/pengiriman', [DeliveryAreaController::class, 'storeDeliveryArea'])->name('delivery-areas.store');
        Route::put('/pengiriman/{area}', [DeliveryAreaController::class, 'updateDeliveryArea'])->name('delivery-areas.update');
    });
