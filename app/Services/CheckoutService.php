<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderTracking;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(
        protected TaxService $taxService,
        protected ShippingService $shippingService
    ) {}

    /**
     * Hitung ringkasan transaksi di backend dari daftar item [product_id => quantity].
     */
    public function previewTotals(
        array $cartItems,
        string $deliveryMethod,
        ?float $customerLat = null,
        ?float $customerLng = null,
        float $discountAmount = 0.0
    ): array {
        $normalized = $this->normalizeCartItems($cartItems);
        if (empty($normalized)) {
            throw ValidationException::withMessages([
                'items' => 'Keranjang belanja masih kosong.',
            ]);
        }

        $products = Product::query()
            ->whereIn('id', array_keys($normalized))
            ->get()
            ->keyBy('id');

        $subtotal = 0.0;
        $lines = [];
        foreach ($normalized as $productId => $qty) {
            $product = $products->get($productId);
            if (! $product || ! $product->is_active) {
                throw ValidationException::withMessages([
                    'items' => 'Ada produk yang sudah tidak tersedia. Silakan perbarui keranjang.',
                ]);
            }
            if ($product->stock < $qty) {
                throw ValidationException::withMessages([
                    'items' => "Stok {$product->name} hanya tersisa {$product->stock}.",
                ]);
            }

            $lineSubtotal = round((float) $product->price * $qty, 0);
            $subtotal += $lineSubtotal;
            $lines[] = [
                'product' => $product,
                'quantity' => $qty,
                'unit_price' => (float) $product->price,
                'subtotal' => $lineSubtotal,
            ];
        }

        $tax = $this->taxService->calculate($subtotal, $discountAmount);
        $shipping = $this->shippingService->calculate($deliveryMethod, $customerLat, $customerLng);

        $totalAmount = $this->taxService->totalWithShipping(
            $tax['taxable_base'],
            $tax['tax_amount'],
            $shipping['available'] ? (float) $shipping['shipping_cost'] : 0.0
        );

        return [
            'lines' => $lines,
            'subtotal' => $tax['subtotal'],
            'discount_amount' => $tax['discount_amount'],
            'taxable_base' => $tax['taxable_base'],
            'tax_rate' => $tax['tax_rate'],
            'tax_amount' => $tax['tax_amount'],
            'shipping' => $shipping,
            'total_amount' => $totalAmount,
        ];
    }

    /**
     * Proses checkout secara atomik dalam DB::transaction() dengan penguncian baris stok.
     */
    public function placeOrder(array $data, ?User $user = null, ?string $idempotencyKey = null): Order
    {
        if ($idempotencyKey) {
            $lockKey = 'checkout_idem_' . sha1($idempotencyKey);
            if (! Cache::add($lockKey, true, 15)) {
                throw ValidationException::withMessages([
                    'order' => 'Pesanan sedang diproses. Mohon tunggu sebentar dan jangan kirim ulang.',
                ]);
            }
        }

        $normalized = $this->normalizeCartItems($data['items'] ?? []);
        if (empty($normalized)) {
            throw ValidationException::withMessages([
                'items' => 'Keranjang belanja masih kosong.',
            ]);
        }
        if (count($normalized) > 50) {
            throw ValidationException::withMessages([
                'items' => 'Terlalu banyak jenis barang dalam satu pesanan (maksimal 50).',
            ]);
        }

        $deliveryMethod = $data['delivery_method'] ?? Order::DELIVERY_PICKUP;
        $customerLat = isset($data['customer_lat']) && $data['customer_lat'] !== '' ? (float) $data['customer_lat'] : null;
        $customerLng = isset($data['customer_lng']) && $data['customer_lng'] !== '' ? (float) $data['customer_lng'] : null;
        $discountAmount = 0.0; // Diskon dihitung hanya dari sumber backend yang sah

        $shipping = $this->shippingService->calculate($deliveryMethod, $customerLat, $customerLng);
        if (! $shipping['available']) {
            throw ValidationException::withMessages([
                'delivery_method' => $shipping['message'],
            ]);
        }

        return DB::transaction(function () use ($data, $user, $normalized, $deliveryMethod, $shipping, $discountAmount) {
            $ids = array_keys($normalized);
            sort($ids);

            $products = Product::query()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0.0;
            $preparedLines = [];

            foreach ($ids as $productId) {
                $product = $products->get($productId);
                $qty = $normalized[$productId];

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'Ada produk yang sudah tidak tersedia. Muat ulang katalog.',
                    ]);
                }
                if (! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->name} sedang nonaktif / tidak tersedia.",
                    ]);
                }
                if ($product->stock < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} hanya tersisa {$product->stock}.",
                    ]);
                }

                $unitPrice = (float) $product->price;
                $lineSubtotal = round($unitPrice * $qty, 0);
                $subtotal += $lineSubtotal;

                $preparedLines[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $tax = $this->taxService->calculate($subtotal, $discountAmount);
            $shippingCost = (float) $shipping['shipping_cost'];
            $totalAmount = $this->taxService->totalWithShipping(
                $tax['taxable_base'],
                $tax['tax_amount'],
                $shippingCost
            );

            $orderNumber = $this->generateOrderNumber();

            $order = Order::query()->create([
                'user_id' => $user?->id,
                'order_number' => $orderNumber,
                'recipient_name' => trim((string) $data['recipient_name']),
                'recipient_phone' => preg_replace('/[\s-]+/', '', trim((string) $data['recipient_phone'])),
                'recipient_email' => ! empty($data['recipient_email']) ? strtolower(trim((string) $data['recipient_email'])) : null,
                'delivery_method' => $deliveryMethod,
                'delivery_address' => $deliveryMethod === Order::DELIVERY_DELIVERY ? trim((string) ($data['delivery_address'] ?? '')) : null,
                'customer_lat' => $shipping['customer_lat'],
                'customer_lng' => $shipping['customer_lng'],
                'payment_method' => $data['payment_method'],
                'note' => ! empty($data['note']) ? trim((string) $data['note']) : null,
                'subtotal' => $tax['subtotal'],
                'discount_amount' => $tax['discount_amount'],
                'tax_rate' => $tax['tax_rate'],
                'tax_amount' => $tax['tax_amount'],
                'shipping_distance' => $deliveryMethod === Order::DELIVERY_DELIVERY ? $shipping['distance_km'] : 0,
                'shipping_rate_per_km' => $shipping['rate_per_km'],
                'shipping_cost' => $shippingCost,
                'total_amount' => $totalAmount,
                'status' => Order::STATUS_MENUNGGU,
                'admin_seen' => false,
            ]);

            foreach ($preparedLines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                $qty = $line['quantity'];
                $newStock = $product->stock - $qty;

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $qty,
                    'subtotal' => $line['subtotal'],
                ]);

                $product->update(['stock' => $newStock]);

                StockMovement::query()->create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'user_id' => $user?->id,
                    'type' => 'keluar_pesanan',
                    'quantity_change' => -$qty,
                    'stock_after' => $newStock,
                    'note' => "Pesanan {$orderNumber}",
                ]);
            }

            OrderTracking::query()->create([
                'order_id' => $order->id,
                'status' => Order::STATUS_MENUNGGU,
                'note' => 'Pesanan diterima toko',
                'location' => null,
                'created_by' => $user?->id,
            ]);

            return $order->load(['items', 'tracking']);
        });
    }

    /**
     * Perbarui status pesanan secara aman dan kembalikan stok jika dibatalkan.
     */
    public function updateStatus(Order $order, string $newStatus, ?User $admin = null, ?string $customNote = null, ?string $location = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $admin, $customNote, $location) {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($newStatus, $lockedOrder->allowedNextStatuses(), true)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status tidak diizinkan dari status saat ini.',
                ]);
            }

            if ($newStatus === Order::STATUS_DIBATALKAN) {
                $items = $lockedOrder->items()->orderBy('product_id')->get();
                foreach ($items as $item) {
                    if (! $item->product_id) {
                        continue;
                    }
                    $product = Product::query()->withTrashed()->whereKey($item->product_id)->lockForUpdate()->first();
                    if (! $product) {
                        continue;
                    }
                    $newStock = $product->stock + $item->quantity;
                    $product->update(['stock' => $newStock]);

                    StockMovement::query()->create([
                        'product_id' => $product->id,
                        'order_id' => $lockedOrder->id,
                        'user_id' => $admin?->id,
                        'type' => 'kembali_batal',
                        'quantity_change' => $item->quantity,
                        'stock_after' => $newStock,
                        'note' => "Pesanan {$lockedOrder->order_number} dibatalkan",
                    ]);
                }
            }

            $updates = [
                'status' => $newStatus,
                'admin_seen' => true,
            ];

            if ($newStatus === Order::STATUS_SELESAI) {
                $updates['completed_at'] = now();
            } elseif ($newStatus === Order::STATUS_DIBATALKAN) {
                $updates['cancelled_at'] = now();
            }

            $lockedOrder->update($updates);

            $defaultNote = match ($newStatus) {
                Order::STATUS_DIPROSES => 'Pesanan dikonfirmasi dan sedang diproses',
                Order::STATUS_DISIAPKAN => $lockedOrder->delivery_method === Order::DELIVERY_DELIVERY
                    ? 'Pesanan selesai disiapkan, menunggu kurir'
                    : 'Pesanan siap diambil di toko',
                Order::STATUS_DALAM_PENGIRIMAN => 'Pesanan sedang dalam pengiriman ke alamat tujuan',
                Order::STATUS_SELESAI => 'Pesanan selesai',
                Order::STATUS_DIBATALKAN => 'Pesanan dibatalkan, stok dikembalikan',
                default => 'Status diperbarui',
            };

            OrderTracking::query()->create([
                'order_id' => $lockedOrder->id,
                'status' => $newStatus,
                'note' => $customNote ? trim($customNote) : $defaultNote,
                'location' => $location ? trim($location) : null,
                'created_by' => $admin?->id,
            ]);

            return $lockedOrder->fresh(['items', 'tracking']);
        });
    }

    /**
     * Normalisasi dan agregasi item keranjang menjadi [product_id => quantity].
     */
    private function normalizeCartItems(array $items): array
    {
        $result = [];
        foreach ($items as $key => $item) {
            if (is_array($item)) {
                $id = (int) ($item['id'] ?? $item['product_id'] ?? 0);
                $qty = (int) ($item['quantity'] ?? $item['q'] ?? 0);
            } else {
                $id = (int) $key;
                $qty = (int) $item;
            }

            if ($id < 1 || $qty < 1 || $qty > 999) {
                throw ValidationException::withMessages([
                    'items' => 'Data jumlah produk pada keranjang tidak valid.',
                ]);
            }

            $result[$id] = ($result[$id] ?? 0) + $qty;
        }

        return $result;
    }

    private function generateOrderNumber(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = 'MW-' . now()->format('Ymd') . '-' . $suffix;
        } while (Order::query()->where('order_number', $code)->exists());

        return $code;
    }
}
