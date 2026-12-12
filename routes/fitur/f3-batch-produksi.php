<?php

/*
| F3 Manajemen Batch, Produksi, dan Status Pesanan — bagian Angellica Ivana
| UC-09 membuka batch dan kuota; UC-10 rekap produksi per varian
*/

use App\Http\Controllers\BatchController;
use App\Http\Controllers\ProductionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:staf'])
    ->prefix('staf')
    ->name('staff.')
    ->group(function () {
        Route::get('/batch', [BatchController::class, 'batches'])->name('batches');
        Route::post('/batch', [BatchController::class, 'storeBatch'])->name('batches.store');
        Route::put('/batch/{batch}', [BatchController::class, 'updateBatch'])->name('batches.update');
        Route::post('/batch/{batch}/mulai-produksi', [BatchController::class, 'startBatchProduction'])->name('batches.start-production');

        Route::get('/produksi', [ProductionController::class, 'production'])->name('production');
    });
