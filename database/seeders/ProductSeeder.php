<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $cats = Category::query()->pluck('id', 'slug');

        $products = [
            ['cat' => 'sembako', 'name' => 'Beras Ramos 5 kg', 'price' => 72000, 'stock' => 24, 'emoji' => '🍚', 'img' => 'images/beras-ramos-5-kg.jpg', 'featured' => true, 'desc' => 'Beras pulen kualitas harian, kemasan 5 kg.'],
            ['cat' => 'sembako', 'name' => 'Minyak Goreng 1 L', 'price' => 17500, 'stock' => 36, 'emoji' => '🫒', 'img' => 'images/minyak-goreng-1-l.jpg', 'featured' => true, 'desc' => 'Minyak goreng sawit jernih kemasan pouch 1 liter.'],
            ['cat' => 'sembako', 'name' => 'Gula Pasir 1 kg', 'price' => 17000, 'stock' => 30, 'emoji' => '🍬', 'img' => 'images/gula-pasir-1-kg.svg', 'featured' => false, 'desc' => 'Gula pasir kristal putih 1 kg.'],
            ['cat' => 'sembako', 'name' => 'Tepung Terigu Serbaguna 1 kg', 'price' => 13000, 'stock' => 20, 'emoji' => '🌾', 'img' => 'images/tepung-terigu-serbaguna-1-kg.jpg', 'featured' => false, 'desc' => 'Cocok untuk gorengan, kue, dan masakan rumah.'],
            ['cat' => 'telur-susu', 'name' => 'Telur Ayam Negeri 1 kg', 'price' => 28000, 'stock' => 18, 'emoji' => '🥚', 'img' => 'images/telur-ayam-negeri-1-kg.jpg', 'featured' => true, 'desc' => 'Telur ayam segar pilihan, isi sekitar 15-16 butir.'],
            ['cat' => 'telur-susu', 'name' => 'Susu Kental Manis Kaleng', 'price' => 12500, 'stock' => 25, 'emoji' => '🥛', 'img' => 'images/susu-kental-manis-kaleng.svg', 'featured' => false, 'desc' => 'Susu kental manis kemasan kaleng 370 gr.'],
            ['cat' => 'telur-susu', 'name' => 'Susu UHT Full Cream 1 L', 'price' => 19500, 'stock' => 20, 'emoji' => '🥛', 'img' => 'images/susu-uht-full-cream-1-l.svg', 'featured' => false, 'desc' => 'Susu UHT segar full cream kemasan kotak 1 liter.'],
            ['cat' => 'mi-makanan-instan', 'name' => 'Mi Goreng Instan (Isi 5)', 'price' => 15500, 'stock' => 40, 'emoji' => '🍜', 'img' => 'images/mi-goreng-instan-isi-5.svg', 'featured' => true, 'desc' => 'Paket hemat 5 bungkus mi goreng instan favorit keluarga.'],
            ['cat' => 'bumbu-dapur', 'name' => 'Kecap Manis Botol 275 ml', 'price' => 14000, 'stock' => 22, 'emoji' => '🫙', 'img' => 'images/kecap-manis-botol-275-ml.svg', 'featured' => false, 'desc' => 'Kecap manis kedelai pilihan untuk tumisan dan bakaran.'],
            ['cat' => 'bumbu-dapur', 'name' => 'Garam Dapur Beryodium 250 gr', 'price' => 3500, 'stock' => 50, 'emoji' => '🧂', 'img' => 'images/garam-dapur-beryodium-250-gr.svg', 'featured' => false, 'desc' => 'Garam halus beryodium untuk masakan sehari-hari.'],
            ['cat' => 'bumbu-dapur', 'name' => 'Saus Sambal Botol 335 ml', 'price' => 15000, 'stock' => 24, 'emoji' => '🌶️', 'img' => 'images/saus-sambal-botol-335-ml.svg', 'featured' => false, 'desc' => 'Saus sambal pedas mantap kemasan botol 335 ml.'],
            ['cat' => 'minuman-kopi', 'name' => 'Kopi Kapal Api Special 165 gr', 'price' => 16500, 'stock' => 20, 'emoji' => '☕', 'img' => 'images/kopi-kapal-api-special-165-gr.svg', 'featured' => false, 'desc' => 'Kopi bubuk hitam aroma mantap 165 gr.'],
            ['cat' => 'minuman-kopi', 'name' => 'Teh Celup Isi 25 Kantong', 'price' => 7500, 'stock' => 28, 'emoji' => '🫖', 'img' => 'images/teh-celup-isi-25-kantong.svg', 'featured' => false, 'desc' => 'Teh celup wangi melati isi 25 kantong.'],
            ['cat' => 'minuman-kopi', 'name' => 'Air Mineral 600 ml (Isi 6)', 'price' => 18000, 'stock' => 30, 'emoji' => '💧', 'img' => 'images/air-mineral-600-ml-isi-6.svg', 'featured' => false, 'desc' => 'Paket isi 6 botol air mineral segar 600 ml.'],
            ['cat' => 'makanan-ringan', 'name' => 'Biskuit Kelapa 300 gr', 'price' => 14500, 'stock' => 22, 'emoji' => '🍪', 'img' => 'images/biskuit-kelapa-300-gr.svg', 'featured' => false, 'desc' => 'Biskuit kelapa renyah teman minum teh atau kopi.'],
            ['cat' => 'makanan-ringan', 'name' => 'Keripik Singkong Balado 200 gr', 'price' => 11000, 'stock' => 26, 'emoji' => '🥔', 'img' => 'images/keripik-singkong-balado-200-gr.svg', 'featured' => false, 'desc' => 'Keripik singkong renyah bumbu balado gurih pedas.'],
            ['cat' => 'kebersihan-rumah', 'name' => 'Sabun Cuci Piring Jeruk Nipis 650 ml', 'price' => 12000, 'stock' => 24, 'emoji' => '🍋', 'img' => 'images/sabun-cuci-piring-jeruk-nipis-650-ml.svg', 'featured' => false, 'desc' => 'Cairan pencuci piring ekstrak jeruk nipis ampuh angkat lemak.'],
            ['cat' => 'kebersihan-rumah', 'name' => 'Deterjen Bubuk 770 gr', 'price' => 18500, 'stock' => 16, 'emoji' => '🧼', 'img' => 'images/deterjen-bubuk-770-gr.svg', 'featured' => false, 'desc' => 'Deterjen bubuk wangi segar untuk cuci tangan maupun mesin.'],
        ];

        foreach ($products as $p) {
            $categoryId = $cats[$p['cat']] ?? null;
            if (! $categoryId) {
                continue;
            }

            Product::query()->updateOrCreate(
                ['slug' => Str::slug($p['name'])],
                [
                    'category_id' => $categoryId,
                    'name' => $p['name'],
                    'description' => $p['desc'],
                    'price' => $p['price'],
                    'stock' => $p['stock'],
                    'low_stock_threshold' => 5,
                    'image_path' => $p['img'],
                    'emoji' => $p['emoji'],
                    'is_active' => true,
                    'is_featured' => $p['featured'],
                ]
            );
        }
    }
}
