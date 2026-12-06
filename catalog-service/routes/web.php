<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PriceController;

// Rute internal antar-layanan (proteksi X-Service-Key)
Route::middleware('internal.auth')->prefix('internal')->group(function () {
    Route::post('/price/calculate', [PriceController::class, 'calculate']);
});
