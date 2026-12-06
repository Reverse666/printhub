<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;

Route::middleware('jwt.auth')->group(function () {
    Route::post('/orders/{order_id}/payments', [PaymentController::class, 'store']);
    Route::get('/orders/{order_id}/payments', [PaymentController::class, 'byOrder']);
    Route::get('/payments/{id}/bukti', [PaymentController::class, 'downloadBukti']);

    Route::middleware('role:admin')->group(function () {
        Route::post('/orders/{order_id}/payments/tunai', [PaymentController::class, 'storeCash']);
        Route::patch('/payments/{id}', [PaymentController::class, 'verify']);
        Route::get('/payments', [PaymentController::class, 'index']);
        Route::get('/reports/income', [PaymentController::class, 'incomeReport']);
    });
});
