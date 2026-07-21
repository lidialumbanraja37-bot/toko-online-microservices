<?php

use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::middleware('verify.token:buyer,seller,admin')->group(function () {
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
});

Route::middleware('verify.token:seller,admin')->group(function () {
    // PENTING: seller/list HARUS didaftarkan sebelum {id} agar tidak dianggap parameter
    Route::get('/orders/seller/list', [OrderController::class, 'sellerOrders']);
    Route::put('/orders/{id}/status', [OrderController::class, 'updateStatus']);
});
