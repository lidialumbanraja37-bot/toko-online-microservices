<?php

namespace App\Http\Controllers;

use App\Jobs\SendOrderNotification;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    // POST /api/orders
    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
            'shipping_address' => 'required|string',
        ]);

        $productIds = collect($request->items)->pluck('product_id')->toArray();
        $products = Product::whereIn('id', $productIds)->where('status', 'active')->get()->keyBy('id');

        foreach ($request->items as $item) {
            $product = $products->get($item['product_id']);
            if (! $product) {
                return response()->json(['error' => 'Produk ID '.$item['product_id'].' tidak ditemukan'], 422);
            }
            if ($product->stock < $item['quantity']) {
                return response()->json(['error' => 'Stok '.$product->name.' tidak cukup. Tersedia: '.$product->stock], 422);
            }
        }

        $order = DB::transaction(function () use ($request, $products) {
            $totalAmount = 0;
            $orderItemsData = [];

            foreach ($request->items as $item) {
                $product = $products->get($item['product_id']);
                $subtotal = $product->price * $item['quantity'];
                $totalAmount += $subtotal;
                $product->decrement('stock', $item['quantity']);

                $orderItemsData[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $item['quantity'],
                    'subtotal' => $subtotal,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $order = Order::create([
                'user_id' => $request->auth_user->id,
                'status' => 'pending',
                'total_amount' => $totalAmount,
                'shipping_address' => $request->shipping_address,
                'notes' => $request->notes,
            ]);

            $order->items()->insert($orderItemsData);

            return $order;
        });

        // Integrasi P9: catat notifikasi "order dibuat" di background (queue)
        SendOrderNotification::dispatch(
            $order->user_id,
            'order_created',
            'Order '.$order->order_number.' berhasil dibuat, menunggu pembayaran.'
        );

        return response()->json($order->load('items'), 201);
    }

    // GET /api/orders — list order buyer
    public function index(Request $request)
    {
        return response()->json(
            Order::with('items')->where('user_id', $request->auth_user->id)->latest()->paginate(10)
        );
    }

    // GET /api/orders/{id} — detail order
    public function show(Request $request, $id)
    {
        $order = Order::with('items')->findOrFail($id);

        if ($request->auth_user->role === 'buyer' && $order->user_id !== $request->auth_user->id) {
            return response()->json(['error' => 'Akses ditolak'], 403);
        }

        return response()->json($order);
    }

    // PUT /api/orders/{id}/status — seller/admin update status
    public function updateStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|in:processing,shipped,delivered,cancelled']);

        $order = Order::findOrFail($id);
        $order->update(['status' => $request->status]);

        return response()->json($order->fresh());
    }

    // GET /api/orders/seller/list — semua order yang mengandung produk seller
    public function sellerOrders(Request $request)
    {
        $orders = Order::with('items')
            ->whereHas('items.product', fn ($q) => $q->where('user_id', $request->auth_user->id))
            ->latest()
            ->paginate(10);

        return response()->json($orders);
    }
}
