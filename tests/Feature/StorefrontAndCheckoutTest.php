<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StorefrontAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::query()->create([
            'name' => 'Sembako',
            'slug' => 'sembako',
            'icon' => '🍚',
        ]);

        $this->product = Product::query()->create([
            'category_id' => $this->category->id,
            'name' => 'Beras Uji 5 kg',
            'slug' => 'beras-uji-5-kg',
            'price' => 50000,
            'stock' => 10,
            'low_stock_threshold' => 3,
            'emoji' => '🍚',
            'is_active' => true,
            'is_featured' => true,
        ]);
    }

    public function test_storefront_pages_load_cleanly(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('Beras Uji 5 kg');
        $this->get('/katalog')->assertStatus(200)->assertSee('Beras Uji 5 kg');
        $this->get('/kategori/sembako')->assertStatus(200)->assertSee('Beras Uji 5 kg');
        $this->get('/katalog?q=Beras')->assertStatus(200)->assertSee('Beras Uji 5 kg');
        $this->get('/keranjang')->assertStatus(200);
        $this->get('/lacak')->assertStatus(200);
    }

    public function test_cart_and_pickup_checkout_calculates_half_percent_tax_and_reduces_stock(): void
    {
        $this->post('/keranjang/tambah', [
            'product_id' => $this->product->id,
            'quantity' => 2,
        ])->assertRedirect();

        $response = $this->post('/checkout', [
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '081234567890',
            'recipient_email' => 'budi@gmail.com',
            'delivery_method' => Order::DELIVERY_PICKUP,
            'payment_method' => 'bayar_di_toko',
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('orders.show', $order->order_number));

        // Subtotal = 2 * 50000 = 100000, Pajak 0.5% = 500, Ongkir Pickup = 0, Total = 100500
        $this->assertSame(100000.0, $order->subtotal);
        $this->assertSame(0.005, $order->tax_rate);
        $this->assertSame(500.0, $order->tax_amount);
        $this->assertSame(0.0, $order->shipping_cost);
        $this->assertSame(100500.0, $order->total_amount);

        $this->assertSame(8, $this->product->fresh()->stock);

        // Struk menampilkan angka persis dari database
        $this->get(route('orders.receipt', $order->order_number))
            ->assertStatus(200)
            ->assertSee('Rp100.000')
            ->assertSee('Rp500')
            ->assertSee('Rp100.500');
    }

    public function test_checkout_rejects_excess_quantity_and_out_of_range_delivery(): void
    {
        Setting::setValue('store_lat', '-7.00000');
        Setting::setValue('store_lng', '110.40000');
        Setting::setValue('ongkir_per_km', '2000');

        // Cek stok berlebih saat checkout
        $this->withSession(['cart' => [$this->product->id => 99]])
            ->postJson('/checkout', [
                'recipient_name' => 'Budi Santoso',
                'recipient_phone' => '081234567890',
                'delivery_method' => Order::DELIVERY_PICKUP,
                'payment_method' => 'bayar_di_toko',
            ])
            ->assertStatus(422);

        // Cek jarak < 100 meter ditolak
        $this->withSession(['cart' => [$this->product->id => 1]])
            ->postJson('/checkout', [
                'recipient_name' => 'Budi Santoso',
                'recipient_phone' => '081234567890',
                'delivery_method' => Order::DELIVERY_DELIVERY,
                'delivery_address' => 'Jalan Dekat Sekali No. 1',
                'customer_lat' => -7.0002,
                'customer_lng' => 110.4000,
                'payment_method' => 'cod',
            ])
            ->assertStatus(422);

        // Cek jarak > 7 km ditolak
        $this->withSession(['cart' => [$this->product->id => 1]])
            ->postJson('/checkout', [
                'recipient_name' => 'Budi Santoso',
                'recipient_phone' => '081234567890',
                'delivery_method' => Order::DELIVERY_DELIVERY,
                'delivery_address' => 'Jalan Jauh Sekali No. 99',
                'customer_lat' => -7.1500,
                'customer_lng' => 110.4000,
                'payment_method' => 'cod',
            ])
            ->assertStatus(422);

        // Cek jarak valid ~1.56 km diterima & ongkir dihitung di server (abaikan manipulasi)
        $res = $this->withSession(['cart' => [$this->product->id => 2]])
            ->postJson('/checkout', [
                'recipient_name' => 'Budi Santoso',
                'recipient_phone' => '081234567890',
                'delivery_method' => Order::DELIVERY_DELIVERY,
                'delivery_address' => 'Jalan Valid No. 12',
                'customer_lat' => -7.0140,
                'customer_lng' => 110.4000,
                'shipping_cost' => 0, // percobaan manipulasi ongkir
                'tax_amount' => 0, // percobaan manipulasi pajak
                'payment_method' => 'cod',
            ]);

        $res->assertStatus(201);
        $order = Order::query()->firstOrFail();
        $this->assertSame(500.0, $order->tax_amount);
        $this->assertSame(3500.0, $order->shipping_cost);
        $this->assertSame(104000.0, $order->total_amount);
    }

    public function test_admin_flow_status_cancel_restores_stock_and_csv_report(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Mba Wiji',
            'username' => 'adminwiji',
            'email' => 'admin@example.test',
            'password' => Hash::make('Rahasia123!'),
            'role' => 'admin',
        ]);

        // Tanpa login tidak boleh akses /admin
        $this->get('/admin')->assertRedirect('/admin/login');

        // Login admin
        $this->post('/admin/login', [
            'username' => 'adminwiji',
            'password' => 'Rahasia123!',
        ])->assertRedirect('/admin');

        // Buat pesanan lalu batalkan -> stok kembali
        $this->withSession(['cart' => [$this->product->id => 2]])
            ->post('/checkout', [
                'recipient_name' => 'Pelanggan Satu',
                'recipient_phone' => '081234567890',
                'delivery_method' => Order::DELIVERY_PICKUP,
                'payment_method' => 'bayar_di_toko',
            ]);

        $order = Order::query()->firstOrFail();
        $this->assertSame(8, $this->product->fresh()->stock);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order->order_number), ['status' => Order::STATUS_DIBATALKAN])
            ->assertRedirect();

        $this->assertSame(Order::STATUS_DIBATALKAN, $order->fresh()->status);
        $this->assertSame(10, $this->product->fresh()->stock);

        // Buat pesanan baru lalu selesaikan -> muncul di laporan & CSV
        $this->actingAs($admin)
            ->withSession(['cart' => [$this->product->id => 2]])
            ->post('/checkout', [
                'recipient_name' => 'Pelanggan Dua',
                'recipient_phone' => '081234567891',
                'delivery_method' => Order::DELIVERY_PICKUP,
                'payment_method' => 'bayar_di_toko',
            ]);

        $completedOrder = Order::query()->latest('id')->firstOrFail();
        foreach ([Order::STATUS_DIPROSES, Order::STATUS_DISIAPKAN, Order::STATUS_SELESAI] as $nextStatus) {
            $this->actingAs($admin)
                ->patch(route('admin.orders.status', $completedOrder->order_number), ['status' => $nextStatus])
                ->assertRedirect();
        }

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertStatus(200)
            ->assertSee($completedOrder->order_number)
            ->assertDontSee($order->order_number);

        $csvRes = $this->actingAs($admin)->get(route('admin.reports.csv'));
        $csvRes->assertStatus(200);
        $this->assertStringContainsString($completedOrder->order_number, $csvRes->streamedContent());

        // Edit detail lengkap produk via admin.products.update
        $this->actingAs($admin)
            ->put(route('admin.products.update', $this->product), [
                'category_id' => $this->category->id,
                'name' => 'Beras Uji Premium 5 kg',
                'price' => 55000,
                'low_stock_threshold' => 4,
                'emoji' => '🌾',
                'description' => 'Deskripsi produk diperbarui',
                'is_active' => 1,
                'is_featured' => 1,
            ])
            ->assertRedirect();

        $this->assertSame('Beras Uji Premium 5 kg', $this->product->fresh()->name);
        $this->assertSame(55000.0, $this->product->fresh()->price);
    }

    public function test_seeders_populate_categories_and_products_with_valid_images(): void
    {
        $this->seed(\Database\Seeders\CategorySeeder::class);
        $this->seed(\Database\Seeders\ProductSeeder::class);

        $this->assertGreaterThanOrEqual(7, Category::query()->count());
        $products = Product::query()->get();
        $this->assertGreaterThanOrEqual(18, $products->count());

        foreach ($products as $prod) {
            if (str_contains($prod->slug, 'beras-uji')) {
                continue;
            }
            $this->assertNotNull($prod->image_path, "Produk {$prod->name} harus memiliki image_path.");
            $this->assertFileExists(public_path($prod->image_path));
        }
    }
}
