<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    // GET /api/products - public, dengan filter & pagination
    public function index(Request $request)
    {
        $query = Product::with('categories')->where('status', 'active');

        if ($request->search) {
            $query->where('name', 'like', '%'.$request->search.'%');
        }

        if ($request->category_id) {
            $query->whereHas('categories', fn ($q) => $q->where('categories.id', $request->category_id));
        }

        return response()->json($query->paginate(12));
    }

    // GET /api/products/{slug} - public
    public function show($slug)
    {
        $product = Product::with('categories')
            ->where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        return response()->json($product);
    }

    // POST /api/products - seller/admin
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:categories,id',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $data = $request->only('name', 'description', 'price', 'stock');
        $data['status'] = $request->status ?? 'active';
        $data['user_id'] = $request->auth_user->id;

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($data);
        $product->categories()->sync($request->category_ids ?? []);

        return response()->json($product->load('categories'), 201);
    }

    // PUT /api/products/{id} - seller (hanya milik sendiri)
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        if ($product->user_id !== $request->auth_user->id) {
            return response()->json(['error' => 'Bukan produk Anda'], 403);
        }

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $request->merge(['image' => $request->file('image')->store('products', 'public')]);
        }

        $product->update($request->only('name', 'description', 'price', 'stock', 'status', 'image'));

        if ($request->category_ids) {
            $product->categories()->sync($request->category_ids);
        }

        return response()->json($product->load('categories'));
    }

    // DELETE /api/products/{id} - seller (soft delete)
    public function destroy(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        if ($product->user_id !== $request->auth_user->id) {
            return response()->json(['error' => 'Bukan produk Anda'], 403);
        }

        $product->delete();

        return response()->json(['message' => 'Produk dihapus']);
    }
}
