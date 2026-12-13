<?php

/*
| F2 Pembayaran QRIS dan Verifikasi — Nova Selvia
| UC-05 sampai UC-08
*/

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

// --- Pelanggan ---
Route::get('/tagihan/{order}', [PaymentController::class, 'invoice'])
    ->middleware('signed')
    ->name('customer.invoice');

Route::post('/tagihan/{order}/bukti-bayar', [PaymentController::class, 'uploadPaymentProof'])
    ->middleware('signed')
    ->name('customer.payment.upload');

// --- Staf ---
Route::middleware(['auth', 'role:staf'])
    ->prefix('staf')
    ->name('staff.')
    ->group(function () {
        Route::get('/pembayaran', [PaymentController::class, 'payments'])->name('payments');
        Route::get('/pembayaran/{payment}/bukti', [PaymentController::class, 'viewPaymentProof'])->name('payments.proof');
        Route::post('/pembayaran/{payment}/terima', [PaymentController::class, 'approvePayment'])->name('payments.approve');
        Route::post('/pembayaran/{payment}/tolak', [PaymentController::class, 'rejectPayment'])->name('payments.reject');
    });
