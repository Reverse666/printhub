<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StockController;

Route::middleware(['jwt.auth', 'role:admin'])->group(function () {
    Route::get('/stocks/menipis', [StockController::class, 'lowStock']);
    Route::get('/stocks', [StockController::class, 'index']);
    Route::post('/stocks', [StockController::class, 'store']);
    Route::put('/stocks/{id}', [StockController::class, 'update']);
    Route::delete('/stocks/{id}', [StockController::class, 'destroy']);
    Route::post('/stocks/{id}/masuk', [StockController::class, 'restock']);
    Route::get('/stocks/{id}/movements', [StockController::class, 'movements']);
});
