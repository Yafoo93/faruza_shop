<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json(Category::query()->orderBy('name')->get());
    }

    public function store(Request $request)
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'Only admins can manage categories.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $name = preg_replace('/\s+/', ' ', trim($validated['name']));
        $exists = Category::query()->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists();

        if ($exists) {
            return response()->json([
                'message' => 'That category already exists.',
                'errors' => ['name' => ['That category already exists.']],
            ], 422);
        }

        return response()->json(Category::create(['name' => $name]), 201);
    }

    public function destroy(Request $request, Category $category)
    {
        if ($request->user()?->role !== 'admin') {
            return response()->json(['message' => 'Only admins can manage categories.'], 403);
        }

        if (Product::query()->where('category', $category->name)->exists()) {
            return response()->json([
                'message' => 'This category is assigned to one or more products and cannot be deleted.',
            ], 422);
        }

        $category->delete();

        return response()->json(['message' => 'Category deleted.']);
    }
}
