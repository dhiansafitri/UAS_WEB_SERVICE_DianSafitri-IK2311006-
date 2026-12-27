<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\KeuanganController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Endpoint Autentikasi Publik (dengan rate limit ketat)
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('api.v1.auth.login');

    // Endpoint Privat (Wajib Sanctum Bearer Token)
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->name('api.v1.auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])
            ->name('api.v1.auth.me');

        // Resource Keuangan Mahasiswa (SIMKEU)
        Route::prefix('keuangan')->group(function () {
            Route::get('/tagihan/{nim}', [KeuanganController::class, 'showTagihan'])
                ->name('api.v1.keuangan.tagihan');

            Route::get('/kelayakan-krs/{nim}', [KeuanganController::class, 'checkKelayakanKrs'])
                ->name('api.v1.keuangan.kelayakan-krs');

            Route::post('/pembayaran/konfirmasi', [KeuanganController::class, 'konfirmasiPembayaran'])
                ->name('api.v1.keuangan.pembayaran.konfirmasi');

            Route::post('/dispensasi', [KeuanganController::class, 'storeDispensasi'])
                ->name('api.v1.keuangan.dispensasi.store');

            Route::get('/tagihan/{id_tagihan}/riwayat', [KeuanganController::class, 'riwayatTagihan'])
                ->name('api.v1.keuangan.tagihan.riwayat');
        });
    });
});
