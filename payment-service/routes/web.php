<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;

Route::middleware('internal.auth')->prefix('internal')->group(function () {
    Route::get('/orders/{order_id}/payment-status', [PaymentController::class, 'internalPaymentStatus']);
});

Route::fallback(function () {
    return response()->json([
        'success' => false,
        'message' => 'Endpoint tidak ditemukan',
    ], 404);
});
