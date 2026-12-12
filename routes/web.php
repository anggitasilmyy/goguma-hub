<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\StaffDashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PONDASI (Silmy) — route bersama
|--------------------------------------------------------------------------
| File ini hanya berisi login dan dashboard Staf.
| Route setiap fitur ada di routes/fitur/*.php dan dimuat otomatis di bawah,
| jadi setiap anggota cukup menambahkan file route miliknya sendiri tanpa
| mengubah file ini.
*/

// --- AUTENTIKASI STAF & PEMILIK ---
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// --- DASHBOARD STAF ---
Route::middleware(['auth', 'role:staf'])
    ->get('/staf/dashboard', [StaffDashboardController::class, 'dashboard'])
    ->name('staff.dashboard');

// --- ROUTE PER FITUR (F1–F4) ---
foreach (glob(__DIR__ . '/fitur/*.php') as $routeFile) {
    require $routeFile;
}
