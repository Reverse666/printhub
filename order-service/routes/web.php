<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderController;

// Rute internal antar-layanan (proteksi X-Service-Key)
Route::middleware('internal.auth')->prefix('internal')->group(function () {
    Route::get('/orders/{id}', [OrderController::class, 'internalShow']);
});
