<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $codes = $request->session()->get('my_order_codes', []);
        $orders = collect();

        if (! empty($codes)) {
            $orders = Order::query()
                ->with(['items', 'tracking'])
                ->whereIn('order_number', $codes)
                ->latest('id')
                ->get();
        }

        return view('orders.index', compact('orders'));
    }

    public function show(string $orderNumber): View
    {
        $order = Order::query()
            ->with(['items', 'tracking'])
            ->where('order_number', strtoupper($orderNumber))
            ->firstOrFail();

        $store = Setting::storeProfile();

        return view('orders.show', compact('order', 'store'));
    }

    public function receipt(string $orderNumber): View
    {
        $order = Order::query()
            ->with('items')
            ->where('order_number', strtoupper($orderNumber))
            ->firstOrFail();

        $store = Setting::storeProfile();

        return view('orders.receipt', compact('order', 'store'));
    }

    public function apiMine(Request $request): JsonResponse
    {
        $codes = collect($request->input('codes', $request->session()->get('my_order_codes', [])))
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter(fn ($c) => preg_match('/^MW-\d{8}-[A-Z0-9]{4,8}$/', $c))
            ->unique()
            ->take(50)
            ->values()
            ->all();

        if (empty($codes)) {
            return response()->json(['orders' => []]);
        }

        $orders = Order::query()
            ->with(['items', 'tracking'])
            ->whereIn('order_number', $codes)
            ->latest('id')
            ->get();

        return response()->json(['orders' => $orders]);
    }
}
