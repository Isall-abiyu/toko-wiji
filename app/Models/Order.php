<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_DISIAPKAN = 'disiapkan';
    public const STATUS_DALAM_PENGIRIMAN = 'dalam_pengiriman';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const STATUS_LABELS = [
        self::STATUS_MENUNGGU => 'Menunggu',
        self::STATUS_DIPROSES => 'Diproses',
        self::STATUS_DISIAPKAN => 'Disiapkan',
        self::STATUS_DALAM_PENGIRIMAN => 'Dalam pengiriman',
        self::STATUS_SELESAI => 'Selesai',
        self::STATUS_DIBATALKAN => 'Dibatalkan',
    ];

    public const DELIVERY_PICKUP = 'pickup';
    public const DELIVERY_DELIVERY = 'delivery';

    public const PAYMENT_LABELS = [
        'bayar_di_toko' => 'Bayar di toko',
        'cod' => 'Bayar di tempat (COD)',
    ];

    protected $fillable = [
        'user_id',
        'order_number',
        'recipient_name',
        'recipient_phone',
        'recipient_email',
        'delivery_method',
        'delivery_address',
        'customer_lat',
        'customer_lng',
        'payment_method',
        'note',
        'subtotal',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'shipping_distance',
        'shipping_rate_per_km',
        'shipping_cost',
        'total_amount',
        'status',
        'admin_seen',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'customer_lat' => 'float',
            'customer_lng' => 'float',
            'subtotal' => 'float',
            'discount_amount' => 'float',
            'tax_rate' => 'float',
            'tax_amount' => 'float',
            'shipping_distance' => 'float',
            'shipping_rate_per_km' => 'float',
            'shipping_cost' => 'float',
            'total_amount' => 'float',
            'admin_seen' => 'boolean',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function tracking(): HasMany
    {
        return $this->hasMany(OrderTracking::class)->orderBy('created_at')->orderBy('id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function allowedNextStatuses(): array
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU => [self::STATUS_DIPROSES, self::STATUS_DIBATALKAN],
            self::STATUS_DIPROSES => [self::STATUS_DISIAPKAN, self::STATUS_DIBATALKAN],
            self::STATUS_DISIAPKAN => $this->delivery_method === self::DELIVERY_DELIVERY
                ? [self::STATUS_DALAM_PENGIRIMAN, self::STATUS_DIBATALKAN]
                : [self::STATUS_SELESAI, self::STATUS_DIBATALKAN],
            self::STATUS_DALAM_PENGIRIMAN => [self::STATUS_SELESAI, self::STATUS_DIBATALKAN],
            default => [],
        };
    }

    public function statusLabel(): string
    {
        if ($this->status === self::STATUS_DISIAPKAN && $this->delivery_method === self::DELIVERY_PICKUP) {
            return 'Disiapkan / Siap diambil';
        }

        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_LABELS[$this->payment_method] ?? $this->payment_method;
    }

    public function deliveryLabel(): string
    {
        return $this->delivery_method === self::DELIVERY_DELIVERY
            ? 'Diantar ke alamat'
            : 'Ambil di toko (Pickup)';
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [self::STATUS_SELESAI, self::STATUS_DIBATALKAN], true);
    }
}
