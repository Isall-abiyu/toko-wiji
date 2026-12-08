<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\ShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(protected ShippingService $shippingService) {}

    public function index(): View
    {
        $completedQuery = Order::query()->where('status', Order::STATUS_SELESAI);

        $stats = [
            'unseen_orders' => Order::query()->where('admin_seen', false)->count(),
            'waiting_orders' => Order::query()->where('status', Order::STATUS_MENUNGGU)->count(),
            'total_orders' => Order::query()->count(),
            'completed_revenue' => (float) $completedQuery->sum('total_amount'),
            'completed_tax' => (float) $completedQuery->sum('tax_amount'),
            'completed_shipping' => (float) $completedQuery->sum('shipping_cost'),
            'active_products' => Product::query()->where('is_active', true)->where('stock', '>', 0)->count(),
            'total_products' => Product::query()->count(),
            'total_categories' => Category::query()->count(),
        ];

        $recentOrders = Order::query()->latest('id')->limit(8)->get();
        $lowStockProducts = Product::query()
            ->with('category')
            ->where(function ($q) {
                $q->whereColumn('stock', '<=', 'low_stock_threshold')
                    ->orWhere('is_active', false);
            })
            ->orderBy('stock')
            ->get();

        $storeConfigured = $this->shippingService->isStoreLocationConfigured();

        return view('admin.dashboard', compact('stats', 'recentOrders', 'lowStockProducts', 'storeConfigured'));
    }

    public function settings(): View
    {
        $store = Setting::storeProfile();
        $storeConfigured = $this->shippingService->isStoreLocationConfigured();

        return view('admin.settings', compact('store', 'storeConfigured'));
    }

    public function updateStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'min:3', 'max:120'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'store_phone' => ['nullable', 'string', 'max:30'],
            'store_whatsapp' => ['nullable', 'string', 'max:30'],
            'opening_hours' => ['nullable', 'string', 'max:120'],
            'store_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'store_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'ongkir_per_km' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        // Pastikan koordinat diisi berpasangan (keduanya terisi atau keduanya kosong)
        $hasLat = isset($validated['store_lat']) && $validated['store_lat'] !== '' && $validated['store_lat'] !== null;
        $hasLng = isset($validated['store_lng']) && $validated['store_lng'] !== '' && $validated['store_lng'] !== null;
        if ($hasLat !== $hasLng) {
            return back()->withInput()->withErrors([
                'store_lat' => 'Latitude dan Longitude toko harus diisi berpasangan atau dikosongkan keduanya.',
            ]);
        }

        foreach ($validated as $key => $value) {
            Setting::setValue($key, $value === null ? '' : (string) $value);
        }

        return back()->with('success', 'Profil toko & pengaturan pengiriman berhasil disimpan.');
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'username' => [
                'required',
                'regex:/^[a-z0-9._]{4,20}$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'current_password' => ['required', 'string'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak cocok.']);
        }

        $updates = [
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
        ];

        if (! empty($validated['new_password'])) {
            $updates['password'] = Hash::make($validated['new_password']);
        }

        $user->update($updates);

        return back()->with('success', 'Akun admin berhasil diperbarui.');
    }
}
