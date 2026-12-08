<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Sembako', 'icon' => '🍚', 'description' => 'Beras, minyak goreng, gula, tepung, dan kebutuhan pokok'],
            ['name' => 'Telur & Susu', 'icon' => '🥚', 'description' => 'Telur ayam, susu kental manis, susu UHT'],
            ['name' => 'Mi & Makanan Instan', 'icon' => '🍜', 'description' => 'Mi instan, bihun, dan makanan siap seduh'],
            ['name' => 'Bumbu Dapur', 'icon' => '🧂', 'description' => 'Garam, kecap, saus, penyedap rasa, dan rempah'],
            ['name' => 'Minuman & Kopi', 'icon' => '☕', 'description' => 'Air mineral, teh celup, kopi sachet, minuman segar'],
            ['name' => 'Makanan Ringan', 'icon' => '🍪', 'description' => 'Biskuit, keripik, dan camilan keluarga'],
            ['name' => 'Kebersihan & Rumah', 'icon' => '🧼', 'description' => 'Sabun cuci piring, deterjen, sabun mandi, tisu'],
        ];

        foreach ($categories as $item) {
            Category::query()->updateOrCreate(
                ['slug' => Str::slug($item['name'])],
                $item
            );
        }
    }
}
