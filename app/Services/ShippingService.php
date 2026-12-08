<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;

class ShippingService
{
    public const MIN_DISTANCE_METERS = 100;
    public const MAX_DISTANCE_KM = 7.0;
    public const EARTH_RADIUS_KM = 6371.0;

    public function getStoreConfig(): array
    {
        $profile = Setting::storeProfile();

        return [
            'lat' => $profile['lat'],
            'lng' => $profile['lng'],
            'ongkir_per_km' => (int) ($profile['ongkir_per_km'] ?? config('store.ongkir_per_km', 2000)),
            'address' => $profile['address'] ?? '',
            'name' => $profile['name'] ?? config('store.name', 'Toko Kelontong Mba Wiji'),
        ];
    }

    public function isValidCoordinate(?float $lat, ?float $lng): bool
    {
        if ($lat === null || $lng === null) {
            return false;
        }

        return is_finite($lat)
            && is_finite($lng)
            && $lat >= -90.0 && $lat <= 90.0
            && $lng >= -180.0 && $lng <= 180.0;
    }

    public function isStoreLocationConfigured(?float $storeLat = null, ?float $storeLng = null): bool
    {
        if ($storeLat !== null || $storeLng !== null) {
            return $this->isValidCoordinate($storeLat, $storeLng);
        }

        $cfg = $this->getStoreConfig();

        return $this->isValidCoordinate(
            is_numeric($cfg['lat']) ? (float) $cfg['lat'] : null,
            is_numeric($cfg['lng']) ? (float) $cfg['lng'] : null
        );
    }

    /**
     * Hitung jarak garis lurus (Haversine) dalam kilometer.
     */
    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLng / 2) ** 2);
        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return self::EARTH_RADIUS_KM * $c;
    }

    /**
     * Bulatkan ongkir ke atas ke kelipatan Rp500 terdekat.
     */
    public function roundUpToNearest500(float $amount): int
    {
        if ($amount <= 0) {
            return 0;
        }

        $normalized = round($amount, 2);

        return (int) (ceil($normalized / 500) * 500);
    }

    /**
     * Hitung status jangkauan, jarak, dan ongkos kirim berdasarkan metode pengiriman & koordinat.
     */
    public function calculate(
        string $deliveryMethod,
        ?float $customerLat = null,
        ?float $customerLng = null,
        ?float $overrideStoreLat = null,
        ?float $overrideStoreLng = null,
        ?int $overrideRatePerKm = null
    ): array {
        $cfg = $this->getStoreConfig();
        $ratePerKm = $overrideRatePerKm ?? max(0, (int) $cfg['ongkir_per_km']);
        $storeLat = $overrideStoreLat ?? (is_numeric($cfg['lat']) ? (float) $cfg['lat'] : null);
        $storeLng = $overrideStoreLng ?? (is_numeric($cfg['lng']) ? (float) $cfg['lng'] : null);
        $storeConfigured = $this->isValidCoordinate($storeLat, $storeLng);

        if ($deliveryMethod === Order::DELIVERY_PICKUP) {
            return [
                'available' => true,
                'store_configured' => $storeConfigured,
                'delivery_method' => Order::DELIVERY_PICKUP,
                'store_lat' => $storeLat,
                'store_lng' => $storeLng,
                'customer_lat' => null,
                'customer_lng' => null,
                'distance_km' => 0.0,
                'distance_meters' => 0,
                'rate_per_km' => 0,
                'shipping_cost' => 0,
                'message' => 'Ambil sendiri di toko (ongkir Rp0).',
            ];
        }

        if (! $storeConfigured) {
            return [
                'available' => false,
                'store_configured' => false,
                'delivery_method' => Order::DELIVERY_DELIVERY,
                'store_lat' => null,
                'store_lng' => null,
                'customer_lat' => $customerLat,
                'customer_lng' => $customerLng,
                'distance_km' => null,
                'distance_meters' => null,
                'rate_per_km' => $ratePerKm,
                'shipping_cost' => 0,
                'message' => 'Pengiriman berbasis lokasi belum aktif karena koordinat toko belum diatur. Gunakan metode Ambil di Toko (Pickup Rp0).',
            ];
        }

        if (! $this->isValidCoordinate($customerLat, $customerLng)) {
            return [
                'available' => false,
                'store_configured' => true,
                'delivery_method' => Order::DELIVERY_DELIVERY,
                'store_lat' => $storeLat,
                'store_lng' => $storeLng,
                'customer_lat' => $customerLat,
                'customer_lng' => $customerLng,
                'distance_km' => null,
                'distance_meters' => null,
                'rate_per_km' => $ratePerKm,
                'shipping_cost' => 0,
                'message' => 'Koordinat lokasi pelanggan tidak valid atau belum diisi.',
            ];
        }

        $rawDistanceKm = $this->haversineKm($storeLat, $storeLng, $customerLat, $customerLng);
        $distanceKm = round($rawDistanceKm, 3);
        $distanceMeters = (int) round($rawDistanceKm * 1000);

        if ($distanceMeters < self::MIN_DISTANCE_METERS) {
            return [
                'available' => false,
                'store_configured' => true,
                'delivery_method' => Order::DELIVERY_DELIVERY,
                'store_lat' => $storeLat,
                'store_lng' => $storeLng,
                'customer_lat' => $customerLat,
                'customer_lng' => $customerLng,
                'distance_km' => $distanceKm,
                'distance_meters' => $distanceMeters,
                'rate_per_km' => $ratePerKm,
                'shipping_cost' => 0,
                'message' => "Jarak garis lurus {$distanceMeters} meter berada di bawah batas minimum pengiriman 100 meter. Silakan pilih Ambil di Toko (Gratis Rp0).",
            ];
        }

        if ($rawDistanceKm > self::MAX_DISTANCE_KM) {
            return [
                'available' => false,
                'store_configured' => true,
                'delivery_method' => Order::DELIVERY_DELIVERY,
                'store_lat' => $storeLat,
                'store_lng' => $storeLng,
                'customer_lat' => $customerLat,
                'customer_lng' => $customerLng,
                'distance_km' => $distanceKm,
                'distance_meters' => $distanceMeters,
                'rate_per_km' => $ratePerKm,
                'shipping_cost' => 0,
                'message' => 'Jarak garis lurus ' . number_format($distanceKm, 2, ',', '.') . ' km melebihi batas maksimum pengiriman 7 km.',
            ];
        }

        $rawCost = $distanceKm * $ratePerKm;
        $shippingCost = $this->roundUpToNearest500($rawCost);

        return [
            'available' => true,
            'store_configured' => true,
            'delivery_method' => Order::DELIVERY_DELIVERY,
            'store_lat' => $storeLat,
            'store_lng' => $storeLng,
            'customer_lat' => $customerLat,
            'customer_lng' => $customerLng,
            'distance_km' => $distanceKm,
            'distance_meters' => $distanceMeters,
            'rate_per_km' => $ratePerKm,
            'shipping_cost' => $shippingCost,
            'message' => 'Alamat dalam jangkauan pengiriman (jarak garis lurus ' . number_format($distanceKm, 2, ',', '.') . ' km).',
        ];
    }
}
