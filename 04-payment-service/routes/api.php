<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware('verify.token:buyer,seller,admin')->group(function () {
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::get('/payments/{id}', [PaymentController::class, 'show']);
});

Route::middleware('verify.token:buyer')->group(function () {
    Route::post('/payments', [PaymentController::class, 'store']);
});

Route::middleware('verify.token:seller,admin')->group(function () {
    Route::put('/payments/{id}/verify', [PaymentController::class, 'verify']);
    Route::put('/payments/{id}/reject', [PaymentController::class, 'reject']);
});
