<?php

use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

// Internal — dipanggil oleh Order Service & Payment Service (server-to-server)
Route::post('/notifications', [NotificationController::class, 'store']);

// Buyer/Seller/Admin — lihat & kelola notifikasi milik sendiri
Route::middleware('verify.token:buyer,seller,admin')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
});
