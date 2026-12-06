<?php

use Illuminate\Support\Facades\Route;

// Tidak ada rute publik web pada file-service; file hanya diakses via API /api/files/{id}/download
Route::fallback(function () {
    return response()->json([
        'success' => false,
        'message' => 'Endpoint tidak ditemukan',
    ], 404);
});
