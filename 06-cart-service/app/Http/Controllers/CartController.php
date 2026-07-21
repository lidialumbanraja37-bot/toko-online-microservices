<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CartController extends Controller
{
    // GET /api/cart — list item cart dengan info produk
    public function index(Request $request)
    {
        $items = CartItem::with('product')->where('user_id', $request->auth_user->id)->get();
        $total = $items->sum(fn ($item) => $item->product->price * $item->quantity);

        return response()->json([
            'items' => $items,
            'count' => $items->sum('quantity'),
            'total' => $total,
        ]);
    }

    // POST /api/cart — tambah item (atau increment qty jika sudah ada)
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $product = Product::where('status', 'active')->findOrFail($request->product_id);

        if ($product->stock < $request->quantity) {
            return response()->json(['error' => 'Stok tidak cukup. Tersedia: '.$product->stock], 422);
        }

        $cartItem = CartItem::where('user_id', $request->auth_user->id)
            ->where('product_id', $request->product_id)->first();

        if ($cartItem) {
            $newQty = $cartItem->quantity + $request->quantity;
            if ($product->stock < $newQty) {
                return response()->json(['error' => 'Total qty melebihi stok tersedia'], 422);
            }
            $cartItem->update(['quantity' => $newQty]);
        } else {
            $cartItem = CartItem::create([
                'user_id' => $request->auth_user->id,
                'product_id' => $request->product_id,
                'quantity' => $request->quantity,
            ]);
        }

        return response()->json($cartItem->load('product'), 201);
    }

    // PATCH /api/cart/{id} — update qty item tertentu
    public function update(Request $request, $id)
    {
        $request->validate(['quantity' => 'required|integer|min:1']);

        $item = CartItem::where('user_id', $request->auth_user->id)->findOrFail($id);

        if ($item->product->stock < $request->quantity) {
            return response()->json(['error' => 'Stok tidak cukup'], 422);
        }

        $item->update(['quantity' => $request->quantity]);

        return response()->json($item->load('product'));
    }

    // DELETE /api/cart/{id} — hapus satu item
    public function destroy(Request $request, $id)
    {
        CartItem::where('user_id', $request->auth_user->id)->findOrFail($id)->delete();

        return response()->json(['message' => 'Item dihapus dari cart']);
    }

    // DELETE /api/cart — kosongkan seluruh cart user
    public function clear(Request $request)
    {
        CartItem::where('user_id', $request->auth_user->id)->delete();

        return response()->json(['message' => 'Cart dikosongkan']);
    }

    // POST /api/cart/checkout — buat order dari semua item cart
    public function checkout(Request $request)
    {
        $request->validate(['shipping_address' => 'required|string']);

        $items = CartItem::with('product')->where('user_id', $request->auth_user->id)->get();

        if ($items->isEmpty()) {
            return response()->json(['error' => 'Cart kosong'], 422);
        }

        $orderPayload = [
            'items' => $items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
            ])->toArray(),
            'shipping_address' => $request->shipping_address,
            'notes' => $request->notes,
        ];

        try {
            $response = Http::withToken($request->bearerToken())
                ->timeout(10)
                ->post(rtrim(config('services.order_service.url'), '/').'/api/orders', $orderPayload);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Order Service tidak dapat dihubungi'], 503);
        }

        if ($response->successful()) {
            CartItem::where('user_id', $request->auth_user->id)->delete();

            return response()->json(['message' => 'Checkout berhasil', 'order' => $response->json()], 201);
        }

        return response()->json([
            'error' => 'Gagal membuat order',
            'detail' => $response->json(),
        ], $response->status());
    }
}
