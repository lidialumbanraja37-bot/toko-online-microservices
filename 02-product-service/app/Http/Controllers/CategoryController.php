<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // GET /api/categories - public
    public function index()
    {
        $categories = Category::where('is_active', true)->get();

        return response()->json($categories);
    }

    // POST /api/categories - admin only
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:categories',
            'description' => 'nullable|string',
        ]);

        $category = Category::create([
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => true,
        ]);

        return response()->json($category, 201);
    }

    // PUT /api/categories/{id} - admin only
    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:100|unique:categories,name,'.$id,
        ]);

        $category->update($request->only('name', 'description', 'is_active'));

        return response()->json($category);
    }

    // DELETE /api/categories/{id} - admin only
    public function destroy($id)
    {
        Category::findOrFail($id)->delete();

        return response()->json(['message' => 'Kategori dihapus']);
    }
}
