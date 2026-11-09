<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

// Internal routes (antar layanan)
Route::middleware('internal.auth')->prefix('internal')->group(function () {
    Route::get('/users/{id}', [UserController::class, 'show']);
});
