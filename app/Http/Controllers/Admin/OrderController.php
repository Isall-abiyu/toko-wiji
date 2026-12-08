<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderTracking;
use App\Models\Setting;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(protected CheckoutService $checkoutService) {}

    public function index(Request $request): View
    {
        $query = Order::query()->with('items');

        $status = trim((string) $request->query('status', ''));
        if ($status !== '' && array_key_exists($status, Order::STATUS_LABELS)) {
            $query->where('status', $status);
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhere('recipient_phone', 'like', "%{$search}%")
                    ->orWhere('recipient_email', 'like', "%{$search}%");
            });
        }

        $orders = $query->latest('id')->paginate(25)->withQueryString();
        $unseenCount = Order::query()->where('admin_seen', false)->count();

        return view('admin.orders.index', compact('orders', 'unseenCount'));
    }

    public function show(string $orderNumber): View
    {
        $order = Order::query()
            ->with(['items', 'tracking'])
            ->where('order_number', strtoupper($orderNumber))
            ->firstOrFail();

        if (! $order->admin_seen) {
            $order->update(['admin_seen' => true]);
        }

        $store = Setting::storeProfile();

        return view('admin.orders.show', compact('order', 'store'));
    }

    public function updateStatus(Request $request, string $orderNumber): RedirectResponse
    {
        $order = Order::query()->where('order_number', strtoupper($orderNumber))->firstOrFail();

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUS_LABELS))],
            'note' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $updated = $this->checkoutService->updateStatus(
                $order,
                $validated['status'],
                $request->user(),
                $validated['note'] ?? null,
                $validated['location'] ?? null
            );
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first() ?? 'Status tidak dapat diubah.');
        }

        return back()->with('success', "Status pesanan {$updated->order_number} diubah menjadi {$updated->statusLabel()}.");
    }

    public function addTracking(Request $request, string $orderNumber): RedirectResponse
    {
        $order = Order::query()->where('order_number', strtoupper($orderNumber))->firstOrFail();

        if ($order->isFinal()) {
            return back()->with('error', 'Pesanan sudah final, info pelacakan tidak dapat ditambah.');
        }

        $validated = $request->validate([
            'note' => ['required', 'string', 'min:3', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        OrderTracking::query()->create([
            'order_id' => $order->id,
            'status' => $order->status,
            'note' => trim($validated['note']),
            'location' => ! empty($validated['location']) ? trim($validated['location']) : null,
            'created_by' => $request->user()?->id,
        ]);

        return back()->with('success', 'Info pelacakan ditambahkan.');
    }

    public function apiPoll(): JsonResponse
    {
        return response()->json([
            'unseen_count' => Order::query()->where('admin_seen', false)->count(),
            'waiting_count' => Order::query()->where('status', Order::STATUS_MENUNGGU)->count(),
            'total_count' => Order::query()->count(),
        ]);
    }
}
