<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\TaxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(protected TaxService $taxService) {}

    public function index(Request $request): View
    {
        $summary = $this->buildCartSummary($request);

        return view('cart.index', $summary);
    }

    public function json(Request $request): JsonResponse
    {
        return response()->json($this->buildCartSummary($request));
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        $product = Product::query()->findOrFail($validated['product_id']);
        $addQty = (int) ($validated['quantity'] ?? 1);

        if (! $product->is_active || $product->stock <= 0) {
            return $this->cartError($request, "{$product->name} sedang tidak tersedia.", 422);
        }

        $cart = $request->session()->get('cart', []);
        $currentQty = (int) ($cart[$product->id] ?? 0);
        $newQty = $currentQty + $addQty;

        if ($newQty > $product->stock) {
            $cart[$product->id] = $product->stock;
            $request->session()->put('cart', $cart);
            $msg = "Stok {$product->name} hanya tersisa {$product->stock}.";

            return $request->expectsJson()
                ? response()->json(array_merge($this->buildCartSummary($request), ['message' => $msg, 'capped' => true]))
                : back()->with('warning', $msg);
        }

        $cart[$product->id] = $newQty;
        $request->session()->put('cart', $cart);

        $msg = "{$product->name} ditambahkan ke keranjang.";

        return $request->expectsJson()
            ? response()->json(array_merge($this->buildCartSummary($request), ['message' => $msg]))
            : back()->with('success', $msg);
    }

    public function update(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $cart = $request->session()->get('cart', []);
        $qty = (int) $validated['quantity'];
        $msg = "Keranjang diperbarui.";

        if ($qty <= 0 || $product->stock <= 0 || ! $product->is_active) {
            unset($cart[$product->id]);
        } elseif ($qty > $product->stock) {
            $cart[$product->id] = $product->stock;
            $msg = "Stok {$product->name} hanya tersisa {$product->stock}.";
        } else {
            $cart[$product->id] = $qty;
        }

        $request->session()->put('cart', $cart);

        return $request->expectsJson()
            ? response()->json(array_merge($this->buildCartSummary($request), ['message' => $msg]))
            : back()->with('success', $msg);
    }

    public function remove(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$product->id]);
        $request->session()->put('cart', $cart);

        $msg = "{$product->name} dihapus dari keranjang.";

        return $request->expectsJson()
            ? response()->json(array_merge($this->buildCartSummary($request), ['message' => $msg]))
            : back()->with('success', $msg);
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $request->session()->forget('cart');

        return $request->expectsJson()
            ? response()->json(array_merge($this->buildCartSummary($request), ['message' => 'Keranjang dikosongkan.']))
            : back()->with('success', 'Keranjang dikosongkan.');
    }

    public function buildCartSummary(Request $request): array
    {
        $rawCart = $request->session()->get('cart', []);
        $ids = array_map('intval', array_keys($rawCart));
        $products = empty($ids)
            ? collect()
            : Product::query()->with('category')->whereIn('id', $ids)->get()->keyBy('id');

        $items = [];
        $cleanedCart = [];
        $subtotal = 0.0;
        $totalCount = 0;
        $hasIssues = false;

        foreach ($rawCart as $id => $qty) {
            $product = $products->get((int) $id);
            if (! $product) {
                continue;
            }
            $qty = max(1, (int) $qty);
            $cleanedCart[$product->id] = $qty;
            $issue = (! $product->is_active || $product->stock < $qty);
            if ($issue) {
                $hasIssues = true;
            }
            $lineSubtotal = round((float) $product->price * $qty, 0);
            $subtotal += $lineSubtotal;
            $totalCount += $qty;

            $items[] = [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category?->name ?? '',
                'price' => (float) $product->price,
                'quantity' => $qty,
                'stock' => $product->stock,
                'is_active' => $product->is_active,
                'emoji' => $product->emoji ?: '🛒',
                'image_url' => $product->safeImageUrl(),
                'subtotal' => $lineSubtotal,
                'issue' => $issue,
                'issue_message' => ! $product->is_active
                    ? 'Produk tidak tersedia'
                    : ($product->stock < $qty ? "Stok tersisa {$product->stock}" : null),
            ];
        }

        if ($cleanedCart !== $rawCart) {
            $request->session()->put('cart', $cleanedCart);
        }

        $tax = $this->taxService->calculate($subtotal, 0.0);

        return [
            'items' => $items,
            'count' => $totalCount,
            'subtotal' => $tax['subtotal'],
            'discount_amount' => $tax['discount_amount'],
            'tax_rate' => $tax['tax_rate'],
            'tax_amount' => $tax['tax_amount'],
            'has_issues' => $hasIssues,
        ];
    }

    private function cartError(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['error' => $message], $status)
            : back()->with('error', $message);
    }
}
