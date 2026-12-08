<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingServiceTest extends TestCase
{
    use RefreshDatabase;
    public function test_pickup_is_always_zero_cost(): void
    {
        $service = new ShippingService();
        $result = $service->calculate(Order::DELIVERY_PICKUP);

        $this->assertTrue($result['available']);
        $this->assertSame(0, $result['shipping_cost']);
        $this->assertSame(0.0, $result['distance_km']);
    }

    public function test_delivery_unavailable_when_store_coordinates_missing(): void
    {
        config(['store.location_lat' => null, 'store.location_lng' => null]);
        $service = new ShippingService();

        $result = $service->calculate(Order::DELIVERY_DELIVERY, -6.99, 110.42);

        $this->assertFalse($result['available']);
        $this->assertFalse($result['store_configured']);
    }

    public function test_delivery_rejects_distance_under_100_meters(): void
    {
        $service = new ShippingService();
        // ~40 meter dari titik toko uji
        $result = $service->calculate(
            Order::DELIVERY_DELIVERY,
            -7.00035,
            110.40000,
            -7.00000,
            110.40000,
            2000
        );

        $this->assertFalse($result['available']);
        $this->assertLessThan(100, $result['distance_meters']);
    }

    public function test_delivery_rejects_distance_over_7_kilometers(): void
    {
        $service = new ShippingService();
        // ~11.1 km
        $result = $service->calculate(
            Order::DELIVERY_DELIVERY,
            -7.10000,
            110.40000,
            -7.00000,
            110.40000,
            2000
        );

        $this->assertFalse($result['available']);
        $this->assertGreaterThan(7.0, $result['distance_km']);
    }

    public function test_delivery_calculates_haversine_and_rounds_up_to_nearest_500(): void
    {
        $service = new ShippingService();
        // ~1.557 km dari (-7.0, 110.4) -> 1.557 * 2000 = 3114 -> bulat ke atas 3500
        $result = $service->calculate(
            Order::DELIVERY_DELIVERY,
            -7.01400,
            110.40000,
            -7.00000,
            110.40000,
            2000
        );

        $this->assertTrue($result['available']);
        $this->assertGreaterThanOrEqual(1.0, $result['distance_km']);
        $this->assertLessThanOrEqual(7.0, $result['distance_km']);
        $this->assertSame(0, $result['shipping_cost'] % 500);
        $this->assertSame(3500, $result['shipping_cost']);
    }
}
