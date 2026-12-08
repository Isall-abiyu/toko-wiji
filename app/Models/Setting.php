<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $row = static::query()->find($key);

        return ($row && $row->value !== null && $row->value !== '') ? $row->value : $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value ?? '']
        );
    }

    public static function storeProfile(): array
    {
        $keys = [
            'store_name' => 'name',
            'store_address' => 'address',
            'store_phone' => 'phone',
            'store_whatsapp' => 'whatsapp',
            'opening_hours' => 'hours',
            'store_lat' => 'lat',
            'store_lng' => 'lng',
            'ongkir_per_km' => 'ongkir_per_km',
        ];

        $profile = [
            'name' => config('store.name', 'Toko Kelontong Mba Wiji'),
            'address' => '',
            'phone' => '',
            'whatsapp' => '',
            'hours' => '',
            'lat' => config('store.location_lat'),
            'lng' => config('store.location_lng'),
            'ongkir_per_km' => config('store.ongkir_per_km', 2000),
        ];

        try {
            $rows = static::query()->whereIn('key', array_keys($keys))->get();
        } catch (\Throwable $e) {
            return $profile;
        }
        foreach ($rows as $row) {
            $mapped = $keys[$row->key] ?? null;
            if ($mapped && $row->value !== null && $row->value !== '') {
                if (in_array($mapped, ['lat', 'lng'], true)) {
                    $profile[$mapped] = is_numeric($row->value) ? (float) $row->value : null;
                } elseif ($mapped === 'ongkir_per_km') {
                    $profile[$mapped] = is_numeric($row->value) ? (int) $row->value : $profile['ongkir_per_km'];
                } else {
                    $profile[$mapped] = $row->value;
                }
            }
        }

        return $profile;
    }
}
