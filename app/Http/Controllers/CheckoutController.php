<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Services\CheckoutService;
use App\Services\ShippingService;
use App\Services\TaxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        protected CheckoutService $checkoutService,
        protected ShippingService $shippingService,
        protected TaxService $taxService,
        protected CartController $cartController
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $summary = $this->cartController->buildCartSummary($request);
        if (empty($summary['items'])) {
            return redirect()->route('cart.index')->with('warning', 'Keranjang belanja Anda masih kosong.');
        }

        $store = Setting::storeProfile();
        $storeConfigured = $this->shippingService->isStoreLocationConfigured();
        $shippingRate = (int) ($store['ongkir_per_km'] ?? config('store.ongkir_per_km', 2000));
        $idempotencyToken = bin2hex(random_bytes(16));

        return view('checkout.index', compact('summary', 'store', 'storeConfigured', 'shippingRate', 'idempotencyToken'));
    }

    /**
     * Endpoint backend untuk menghitung estimasi pajak (0,5%) & ongkir (Haversine) secara live.
     */
    public function quote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'delivery_method' => ['required', Rule::in([Order::DELIVERY_PICKUP, Order::DELIVERY_DELIVERY])],
            'customer_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'customer_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'items' => ['nullable', 'array'],
        ]);

        $cart = $request->hasSession() ? $request->session()->get('cart', []) : [];
        if (empty($cart) && ! empty($validated['items'])) {
            $cart = $validated['items'];
        }
        if (empty($cart)) {
            return response()->json(['error' => 'Keranjang belanja masih kosong.'], 422);
        }

        try {
            $preview = $this->checkoutService->previewTotals(
                $cart,
                $validated['delivery_method'],
                isset($validated['customer_lat']) ? (float) $validated['customer_lat'] : null,
                isset($validated['customer_lng']) ? (float) $validated['customer_lng'] : null
            );
        } catch (ValidationException $e) {
            return response()->json([
                'error' => collect($e->errors())->flatten()->first() ?? 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'subtotal' => $preview['subtotal'],
            'discount_amount' => $preview['discount_amount'],
            'tax_rate' => $preview['tax_rate'],
            'tax_amount' => $preview['tax_amount'],
            'shipping' => $preview['shipping'],
            'total_amount' => $preview['total_amount'],
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'min:3', 'max:100'],
            'recipient_phone' => ['required', 'string', 'regex:/^(\+62|0)[0-9\s-]{8,16}$/'],
            'recipient_email' => ['nullable', 'email', 'max:150'],
            'delivery_method' => ['required', Rule::in([Order::DELIVERY_PICKUP, Order::DELIVERY_DELIVERY])],
            'delivery_address' => ['required_if:delivery_method,' . Order::DELIVERY_DELIVERY, 'nullable', 'string', 'min:8', 'max:500'],
            'customer_lat' => ['required_if:delivery_method,' . Order::DELIVERY_DELIVERY, 'nullable', 'numeric', 'between:-90,90'],
            'customer_lng' => ['required_if:delivery_method,' . Order::DELIVERY_DELIVERY, 'nullable', 'numeric', 'between:-180,180'],
            'payment_method' => ['required', Rule::in(['bayar_di_toko', 'cod'])],
            'note' => ['nullable', 'string', 'max:500'],
            'idempotency_token' => ['nullable', 'string', 'max:64'],
        ], [
            'recipient_name.min' => 'Isi nama penerima minimal 3 huruf.',
            'recipient_phone.regex' => 'Isi nomor telepon Indonesia yang valid, mis. 081234567890.',
            'recipient_email.email' => 'Format email tidak valid.',
            'delivery_address.required_if' => 'Alamat pengiriman wajib diisi untuk metode diantar.',
            'delivery_address.min' => 'Isi alamat pengiriman dengan lengkap (minimal 8 karakter).',
            'customer_lat.required_if' => 'Koordinat lokasi (latitude) wajib diisi untuk pengiriman.',
            'customer_lng.required_if' => 'Koordinat lokasi (longitude) wajib diisi untuk pengiriman.',
        ]);

        // Ambil item dari session cart (atau payload API jika dipanggil langsung lewat API)
        $items = $request->session()->get('cart', []);
        if (empty($items) && is_array($request->input('items'))) {
            $items = $request->input('items');
        }

        try {
            $order = $this->checkoutService->placeOrder(
                array_merge($validated, ['items' => $items]),
                $request->user(),
                $validated['idempotency_token'] ?? null
            );
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => collect($e->errors())->flatten()->first() ?? 'Gagal memproses pesanan.',
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withErrors($e->errors())->withInput();
        }

        // Kosongkan keranjang dan simpan kode pesanan di sesi pelanggan
        $request->session()->forget('cart');
        $mine = $request->session()->get('my_order_codes', []);
        array_unshift($mine, $order->order_number);
        $request->session()->put('my_order_codes', array_slice(array_values(array_unique($mine)), 0, 50));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesanan berhasil dibuat.',
                'order' => [
                    'order_number' => $order->order_number,
                    'subtotal' => $order->subtotal,
                    'discount_amount' => $order->discount_amount,
                    'tax_rate' => $order->tax_rate,
                    'tax_amount' => $order->tax_amount,
                    'shipping_distance' => $order->shipping_distance,
                    'shipping_cost' => $order->shipping_cost,
                    'total_amount' => $order->total_amount,
                    'status' => $order->status,
                    'status_label' => $order->statusLabel(),
                    'redirect_url' => route('orders.show', $order->order_number),
                    'receipt_url' => route('orders.receipt', $order->order_number),
                ],
            ], 201);
        }

        return redirect()
            ->route('orders.show', $order->order_number)
            ->with('success', "Pesanan {$order->order_number} berhasil dibuat!");
    }
}
