<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function index(Request $request, ?string $orderNumber = null): View
    {
        $code = strtoupper(trim((string) ($orderNumber ?? $request->query('no', ''))));
        $order = null;
        $notFound = false;

        if ($code !== '') {
            $order = Order::query()
                ->with(['items', 'tracking'])
                ->where('order_number', $code)
                ->first();

            if (! $order) {
                $notFound = true;
            }
        }

        $store = Setting::storeProfile();

        return view('tracking.index', compact('code', 'order', 'notFound', 'store'));
    }

    public function apiTrack(string $orderNumber): JsonResponse
    {
        $code = strtoupper(trim($orderNumber));
        $order = Order::query()
            ->with(['items', 'tracking'])
            ->where('order_number', $code)
            ->first();

        if (! $order) {
            return response()->json(['error' => 'Kode pesanan tidak ditemukan.'], 404);
        }

        return response()->json([
            'order' => $order,
            'status_label' => $order->statusLabel(),
        ]);
    }
}
