<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PriceOptionController;
use App\Http\Controllers\PriceController;

Route::middleware('jwt.auth')->group(function () {
    // Akses login (pelanggan & admin)
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{id}', [ProductController::class, 'show']);
    Route::post('/price/calculate', [PriceController::class, 'calculate']);

    // Akses admin
    Route::middleware('role:admin')->group(function () {
        // Kelola produk
        Route::post('/products', [ProductController::class, 'store']);
        Route::put('/products/{id}', [ProductController::class, 'update']);
        Route::delete('/products/{id}', [ProductController::class, 'destroy']);

        // Kelola opsi harga
        Route::post('/products/{id}/options', [PriceOptionController::class, 'store']);
        Route::put('/options/{id}', [PriceOptionController::class, 'update']);
        Route::delete('/options/{id}', [PriceOptionController::class, 'destroy']);
    });
});
