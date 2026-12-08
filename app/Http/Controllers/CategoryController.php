<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function show(Request $request, Category $category): View
    {
        $categories = Category::query()->withCount('products')->orderBy('id')->get();

        $query = Product::query()
            ->with('category')
            ->where('category_id', $category->id);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $sort = $request->query('urutkan', 'nama');
        match ($sort) {
            'murah' => $query->orderBy('price', 'asc'),
            'mahal' => $query->orderBy('price', 'desc'),
            default => $query->orderBy('name', 'asc'),
        };

        $products = $query->get();
        $store = Setting::storeProfile();

        return view('products.index', [
            'categories' => $categories,
            'products' => $products,
            'activeCategory' => $category,
            'store' => $store,
        ]);
    }

    public function apiIndex(): JsonResponse
    {
        return response()->json([
            'categories' => Category::query()->withCount('products')->orderBy('id')->get(),
        ]);
    }
}
