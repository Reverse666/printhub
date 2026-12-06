<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderController;

Route::middleware('jwt.auth')->group(function () {
    // Khusus pelanggan: Buat pesanan
    Route::post('/orders', [OrderController::class, 'store'])->middleware('role:pelanggan');

    // Login (pelanggan & admin)
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::patch('/orders/{id}/batal', [OrderController::class, 'batal']);

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus']);
    });
});
