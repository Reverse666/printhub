<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StockController;

Route::middleware('internal.auth')->prefix('internal')->group(function () {
    Route::post('/stock/consume', [StockController::class, 'consume']);
});

Route::fallback(function () {
    return response()->json([
        'success' => false,
        'message' => 'Endpoint tidak ditemukan',
    ], 404);
});
