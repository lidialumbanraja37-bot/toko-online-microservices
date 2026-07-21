<?php

namespace App\Http\Controllers;

use App\Jobs\SendPaymentNotification;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    // POST /api/payments — buyer upload bukti bayar
    public function store(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'amount' => 'required|numeric|min:1',
            'proof_image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $order = Order::findOrFail($request->order_id);

        if ($order->user_id !== $request->auth_user->id) {
            return response()->json(['error' => 'Order bukan milik Anda'], 403);
        }

        if ($order->status !== 'pending') {
            return response()->json(['error' => 'Order tidak dalam status pending'], 422);
        }

        $existing = Payment::where('order_id', $request->order_id)->where('status', 'pending')->first();
        if ($existing) {
            return response()->json(['error' => 'Sudah ada pembayaran pending untuk order ini'], 422);
        }

        $path = $request->file('proof_image')->store('payments', 'public');

        $payment = Payment::create([
            'order_id' => $request->order_id,
            'user_id' => $request->auth_user->id,
            'amount' => $request->amount,
            'proof_image' => $path,
            'status' => 'pending',
        ]);

        return response()->json($payment->load('order'), 201);
    }

    // PUT /api/payments/{id}/verify — seller verifikasi
    public function verify(Request $request, $id)
    {
        $payment = Payment::with('order')->findOrFail($id);

        if ($payment->status !== 'pending') {
            return response()->json(['error' => 'Payment sudah diproses'], 422);
        }

        $payment->update([
            'status' => 'verified',
            'verified_by' => $request->auth_user->id,
            'verified_at' => now(),
        ]);

        $payment->order->update(['status' => 'processing']);

        // Integrasi P9: notifikasi "pembayaran diverifikasi" di background
        SendPaymentNotification::dispatch(
            $payment->user_id,
            'payment_verified',
            'Pembayaran untuk order '.$payment->order->order_number.' telah diverifikasi.'
        );

        return response()->json($payment->fresh()->load('order'));
    }

    // PUT /api/payments/{id}/reject — seller tolak
    public function reject(Request $request, $id)
    {
        $request->validate(['notes' => 'required|string']);

        $payment = Payment::with('order')->findOrFail($id);

        if ($payment->status !== 'pending') {
            return response()->json(['error' => 'Payment sudah diproses'], 422);
        }

        $payment->update([
            'status' => 'rejected',
            'notes' => $request->notes,
            'verified_by' => $request->auth_user->id,
            'verified_at' => now(),
        ]);

        $payment->order->update(['status' => 'pending']);

        SendPaymentNotification::dispatch(
            $payment->user_id,
            'payment_rejected',
            'Pembayaran untuk order '.$payment->order->order_number.' ditolak: '.$request->notes
        );

        return response()->json($payment->fresh()->load('order'));
    }

    // GET /api/payments — list payment (seller: semua | buyer: milik sendiri)
    public function index(Request $request)
    {
        $query = Payment::with('order', 'buyer');

        if ($request->auth_user->role === 'buyer') {
            $query->where('user_id', $request->auth_user->id);
        }

        return response()->json($query->latest()->paginate(10));
    }

    // GET /api/payments/{id} — detail payment
    public function show(Request $request, $id)
    {
        $payment = Payment::with('order', 'buyer')->findOrFail($id);

        if ($request->auth_user->role === 'buyer' && $payment->user_id !== $request->auth_user->id) {
            return response()->json(['error' => 'Akses ditolak'], 403);
        }

        return response()->json($payment);
    }
}
