<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FileController;

Route::middleware('jwt.auth')->group(function () {
    Route::post('/orders/{order_id}/files', [FileController::class, 'store']);
    Route::get('/orders/{order_id}/files', [FileController::class, 'index']);
    Route::get('/files/{id}/download', [FileController::class, 'download']);
    Route::delete('/files/{id}', [FileController::class, 'destroy']);
});
