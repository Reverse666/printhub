<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\CatalogController as AdminCatalogController;
use App\Http\Controllers\Admin\StockController as AdminStockController;

Route::get('/', function () {
    return redirect()->route('catalog.index');
});

// Rute Guest (tanpa login)
Route::middleware('guest.session')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// Rute Pelanggan (wajib login)
Route::middleware('auth.session')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Katalog
    Route::get('/katalog', [CatalogController::class, 'index'])->name('catalog.index');

    // Pesanan
    Route::get('/pesanan/buat', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/pesanan/hitung-harga', [OrderController::class, 'calculatePrice'])->name('orders.calculate');
    Route::post('/pesanan', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{id}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{id}/batal', [OrderController::class, 'batal'])->name('orders.batal');

    // File Cetak
    Route::post('/pesanan/{id}/files', [OrderController::class, 'uploadFile'])->name('orders.files.upload');
    Route::get('/files/{id}/download', [OrderController::class, 'downloadFile'])->name('files.download');
    Route::delete('/files/{id}', [OrderController::class, 'deleteFile'])->name('files.destroy');

    // Pembayaran
    Route::post('/pesanan/{id}/payments', [OrderController::class, 'uploadPayment'])->name('orders.payments.upload');
    Route::get('/payments/{id}/bukti', [OrderController::class, 'downloadPaymentBukti'])->name('payments.bukti');

    // Rute Admin
    Route::middleware('admin.session')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Kelola Pesanan
        Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/{id}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('/pesanan/{id}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/pesanan/{id}/tunai', [AdminOrderController::class, 'storeCashPayment'])->name('orders.tunai');

        // Verifikasi Pembayaran
        Route::get('/pembayaran', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::patch('/pembayaran/{id}', [AdminPaymentController::class, 'verify'])->name('payments.verify');

        // Kelola Katalog
        Route::get('/katalog', [AdminCatalogController::class, 'index'])->name('catalog.index');
        Route::post('/katalog/produk', [AdminCatalogController::class, 'storeProduct'])->name('catalog.products.store');
        Route::put('/katalog/produk/{id}', [AdminCatalogController::class, 'updateProduct'])->name('catalog.products.update');
        Route::delete('/katalog/produk/{id}', [AdminCatalogController::class, 'destroyProduct'])->name('catalog.products.destroy');
        Route::post('/katalog/produk/{id}/opsi', [AdminCatalogController::class, 'storeOption'])->name('catalog.options.store');
        Route::put('/katalog/opsi/{id}', [AdminCatalogController::class, 'updateOption'])->name('catalog.options.update');
        Route::delete('/katalog/opsi/{id}', [AdminCatalogController::class, 'destroyOption'])->name('catalog.options.destroy');

        // Kelola Stok
        Route::get('/stok', [AdminStockController::class, 'index'])->name('stocks.index');
        Route::post('/stok', [AdminStockController::class, 'store'])->name('stocks.store');
        Route::put('/stok/{id}', [AdminStockController::class, 'update'])->name('stocks.update');
        Route::delete('/stok/{id}', [AdminStockController::class, 'destroy'])->name('stocks.destroy');
        Route::post('/stok/{id}/masuk', [AdminStockController::class, 'restock'])->name('stocks.restock');
        Route::get('/stok/{id}/riwayat', [AdminStockController::class, 'movements'])->name('stocks.movements');
    });
});
