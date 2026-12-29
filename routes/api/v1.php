<?php

use App\Http\Controllers\Api\V1\SystemController;
use Illuminate\Support\Facades\Route;

// Endpoint pengujian API versi 1
Route::get('/test', function () {
    return response()->json([
        'message' => 'RIDEON API v1 is running',
        'version' => 'v1',
    ]);
})->name('test');

// Endpoint pemeriksaan kondisi layanan backend
Route::get('/health', [SystemController::class, 'health'])
    ->name('health');

// Route authentication dan profile
require __DIR__.'/v1/auth.php';

// Route transaksi keuangan
require __DIR__.'/v1/transactions.php';

// Route kendaraan, servis dan notifikasi
require __DIR__.'/v1/vehicles.php';

// Route dashboard dan laporan
require __DIR__.'/v1/reports.php';
