<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // POST /api/notifications
    // Endpoint INTERNAL — dipanggil oleh Order Service & Payment Service
    // (lewat Job di background) saat order dibuat / payment diverifikasi/ditolak.
    // Tidak memakai middleware verify.token karena dipanggil server-to-server,
    // bukan oleh buyer/seller langsung dari Postman/frontend.
    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'type' => 'required|string|max:50',
            'message' => 'required|string',
        ]);

        $notification = Notification::create([
            'user_id' => $request->user_id,
            'type' => $request->type,
            'message' => $request->message,
            'is_read' => false,
        ]);

        return response()->json($notification, 201);
    }

    // GET /api/notifications — list notifikasi milik user yang login
    public function index(Request $request)
    {
        $notifications = Notification::where('user_id', $request->auth_user->id)
            ->latest()
            ->paginate(10);

        return response()->json([
            'unread_count' => Notification::where('user_id', $request->auth_user->id)
                ->where('is_read', false)->count(),
            'notifications' => $notifications,
        ]);
    }

    // PUT /api/notifications/{id}/read — tandai satu notifikasi sudah dibaca
    public function markAsRead(Request $request, $id)
    {
        $notification = Notification::where('user_id', $request->auth_user->id)->findOrFail($id);
        $notification->update(['is_read' => true]);

        return response()->json($notification);
    }

    // PUT /api/notifications/read-all — tandai semua sudah dibaca
    public function markAllAsRead(Request $request)
    {
        Notification::where('user_id', $request->auth_user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['message' => 'Semua notifikasi ditandai sudah dibaca']);
    }
}
