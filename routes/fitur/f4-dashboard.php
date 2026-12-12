<?php

/*
| F4 Dashboard Penjualan dan Ulasan Pelanggan — Neng Audy Agustin
| UC-13 sampai UC-16
*/

use App\Http\Controllers\OwnerController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

// --- Pelanggan ---
Route::post('/pesanan/{order}/ulasan', [ReviewController::class, 'storeReview'])->name('customer.review.store');

// --- Pemilik ---
Route::middleware(['auth', 'role:pemilik'])
    ->prefix('pemilik')
    ->name('owner.')
    ->group(function () {
        Route::get('/dashboard', [OwnerController::class, 'dashboard'])->name('dashboard');
        Route::get('/pelanggan', [OwnerController::class, 'customers'])->name('customers');
        Route::get('/laporan/csv', [OwnerController::class, 'exportSalesCsv'])->name('reports.csv');
        Route::get('/ulasan', [OwnerController::class, 'reviews'])->name('reviews');
    });
