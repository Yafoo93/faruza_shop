<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

        DB::transaction(function () use ($category) {
            $category = Category::query()->lockForUpdate()->findOrFail($category->id);
            if (Product::query()->where('category', $category->name)->exists()) {
                abort(422, 'This category is assigned to one or more products and cannot be deleted.');
            }

            $category->delete();
        });
        return response()->json(['message' => 'Category deleted.']);
    }

    public function show(Request $request, Category $category)
    {
        $products = Product::query()->where('category', $category->name);
        if ($request->user()?->role !== 'admin') {
            $products->whereNull('archived_at');
        }

        return response()->json($products->orderBy('name')
            ->get(['id', 'name', 'sku', 'selling_price', 'stock_qty', 'archived_at']));
    }

    public function update(Request $request, Category $category)
    {
        abort_unless($request->user()?->role === 'admin', 403);
        $validated = $request->validate(['name' => 'required|string|max:100']);
        $name = preg_replace('/\s+/', ' ', trim($validated['name']));

        return DB::transaction(function () use ($category, $name) {
            $category = Category::query()->lockForUpdate()->findOrFail($category->id);
            if (Category::query()->where('id', '!=', $category->id)
                ->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
                throw ValidationException::withMessages(['name' => 'That category already exists.']);
            }

            $previousName = $category->name;
            $category->update(['name' => $name]);
            Product::query()->where('category', $previousName)->update(['category' => $name]);

            return response()->json($category);
        });
    }
}
