<?php

use App\Http\Controllers\CartController;
use Illuminate\Support\Facades\Route;

Route::middleware('verify.token:buyer,seller,admin')->group(function () {
    Route::get('/cart', [CartController::class, 'index']);
    Route::post('/cart', [CartController::class, 'store']);
    Route::patch('/cart/{id}', [CartController::class, 'update']);
    Route::delete('/cart/{id}', [CartController::class, 'destroy']);
    Route::delete('/cart', [CartController::class, 'clear']);

    // PENTING: /cart/checkout HARUS didaftarkan sebelum /cart/{id} yang pakai method sama
    // (di sini aman karena checkout POST dan destroy DELETE beda method, tapi urutan tetap dijaga)
    Route::post('/cart/checkout', [CartController::class, 'checkout']);
});
