<?php

return [
    'name' => env('STORE_NAME', 'Toko Kelontong Mba Wiji'),
    'location_lat' => env('STORE_LOCATION_LAT') !== null && env('STORE_LOCATION_LAT') !== '' ? (float) env('STORE_LOCATION_LAT') : null,
    'location_lng' => env('STORE_LOCATION_LNG') !== null && env('STORE_LOCATION_LNG') !== '' ? (float) env('STORE_LOCATION_LNG') : null,
    'ongkir_per_km' => (int) env('ONGKIR_PER_KM', 2000),
    'min_delivery_meters' => 100,
    'max_delivery_km' => 7.0,
    'tax_rate' => 0.005, // Wajib 0,5%
    'admin_setup_key' => env('ADMIN_SETUP_KEY', ''),
];
