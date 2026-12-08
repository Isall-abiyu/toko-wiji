<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()->orderBy('name')->get();
        $query = Product::query()->with('category');

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $categoryId = $request->query('category_id');
        if ($categoryId) {
            $query->where('category_id', (int) $categoryId);
        }

        $products = $query->orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'emoji' => ['nullable', 'string', 'max:20'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $imagePath = $this->handleImageUpload($request);

        DB::transaction(function () use ($validated, $imagePath, $request) {
            $slug = $this->uniqueSlug($validated['name']);
            $product = Product::query()->create([
                'category_id' => $validated['category_id'],
                'name' => trim($validated['name']),
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'price' => $validated['price'],
                'stock' => $validated['stock'],
                'low_stock_threshold' => $validated['low_stock_threshold'] ?? 5,
                'image_path' => $imagePath,
                'emoji' => $validated['emoji'] ?: '🛒',
                'is_active' => $request->boolean('is_active', true),
                'is_featured' => $request->boolean('is_featured', false),
            ]);

            if ($product->stock > 0) {
                StockMovement::query()->create([
                    'product_id' => $product->id,
                    'user_id' => $request->user()?->id,
                    'type' => 'stok_masuk',
                    'quantity_change' => $product->stock,
                    'stock_after' => $product->stock,
                    'note' => 'Stok awal produk baru',
                ]);
            }
        });

        return back()->with('success', 'Produk baru berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'emoji' => ['nullable', 'string', 'max:20'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $imagePath = $this->handleImageUpload($request) ?? $product->image_path;

        $product->update([
            'category_id' => $validated['category_id'],
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'low_stock_threshold' => $validated['low_stock_threshold'] ?? $product->low_stock_threshold,
            'image_path' => $imagePath,
            'emoji' => $validated['emoji'] ?: ($product->emoji ?: '🛒'),
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        return back()->with('success', "Produk {$product->name} berhasil diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;
        $product->delete();

        return back()->with('success', "Produk {$name} diarsipkan.");
    }

    public function stockIndex(): View
    {
        $products = Product::query()->with('category')->orderBy('stock')->orderBy('name')->get();
        $movements = StockMovement::query()->with(['product', 'user', 'order'])->latest('id')->limit(30)->get();

        return view('admin.stock.index', compact('products', 'movements'));
    }

    public function updateStock(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'price' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($product, $validated, $request) {
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $oldStock = $locked->stock;
            $newStock = (int) $validated['stock'];

            $updates = [
                'stock' => $newStock,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $locked->is_active,
            ];
            if (array_key_exists('price', $validated) && $validated['price'] !== null) {
                $updates['price'] = $validated['price'];
            }

            $locked->update($updates);

            if ($newStock !== $oldStock) {
                StockMovement::query()->create([
                    'product_id' => $locked->id,
                    'user_id' => $request->user()?->id,
                    'type' => 'penyesuaian',
                    'quantity_change' => $newStock - $oldStock,
                    'stock_after' => $newStock,
                    'note' => $validated['note'] ?: 'Penyesuaian stok oleh admin',
                ]);
            }
        });

        return back()->with('success', "Stok {$product->name} berhasil diperbarui.");
    }

    private function handleImageUpload(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $file = $request->file('image');
        $safeName = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
            . '-' . Str::lower(Str::random(6))
            . '.' . $file->getClientOriginalExtension();

        $dir = public_path('images');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file->move($dir, $safeName);

        return 'images/' . $safeName;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;
        $i = 1;
        while (Product::query()->withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
