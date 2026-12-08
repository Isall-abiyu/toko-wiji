<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function home(Request $request): View
    {
        $categories = Category::query()
            ->withCount('products')
            ->with(['products' => fn ($q) => $q->whereNotNull('image_path')->orderBy('id')])
            ->orderBy('id')
            ->get();
        $featuredProducts = Product::query()
            ->with('category')
            ->where('is_featured', true)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $products = $this->filterProducts($request);
        $store = Setting::storeProfile();

        return view('storefront.home', compact('categories', 'featuredProducts', 'products', 'store'));
    }

    public function index(Request $request): View
    {
        $categories = Category::query()->withCount('products')->orderBy('id')->get();
        $products = $this->filterProducts($request);
        $store = Setting::storeProfile();

        return view('products.index', compact('categories', 'products', 'store'));
    }

    public function show(Product $product): View
    {
        $product->load('category');
        $related = Product::query()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->limit(4)
            ->get();

        return view('products.show', compact('product', 'related'));
    }

    public function about(): View
    {
        $store = Setting::storeProfile();

        return view('storefront.about', compact('store'));
    }

    public function contact(): View
    {
        $store = Setting::storeProfile();

        return view('storefront.contact', compact('store'));
    }

    public function apiIndex(Request $request): JsonResponse
    {
        $categories = Category::query()
            ->withCount('products')
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'icon', 'description']);

        $products = $this->filterProducts($request)->map(function (Product $p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'category_id' => $p->category_id,
                'category_name' => $p->category?->name ?? '',
                'price' => (float) $p->price,
                'stock' => $p->stock,
                'low_stock_threshold' => $p->low_stock_threshold,
                'image_url' => $p->safeImageUrl(),
                'emoji' => $p->emoji ?: '🛒',
                'is_active' => $p->is_active,
                'is_featured' => $p->is_featured,
            ];
        });

        return response()->json([
            'categories' => $categories,
            'products' => $products,
            'store' => Setting::storeProfile(),
        ]);
    }

    private function filterProducts(Request $request)
    {
        $query = Product::query()->with('category');

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $categorySlug = trim((string) $request->query('kategori', ''));
        if ($categorySlug !== '' && $categorySlug !== 'semua') {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        $sort = $request->query('urutkan', 'nama');
        match ($sort) {
            'murah' => $query->orderBy('price', 'asc'),
            'mahal' => $query->orderBy('price', 'desc'),
            default => $query->orderBy('name', 'asc'),
        };

        return $query->get();
    }
}
