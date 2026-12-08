<?php

namespace App\Services;

class TaxService
{
    public const RATE = 0.005; // 0,5%

    /**
     * Hitung pajak transaksi 0,5% dari total subtotal barang setelah diskon.
     * Ongkir tidak dimasukkan ke dasar pengenaan pajak.
     */
    public function calculate(float $subtotal, float $discountAmount = 0.0): array
    {
        $cleanSubtotal = max(0.0, round($subtotal, 0));
        $cleanDiscount = max(0.0, min($cleanSubtotal, round($discountAmount, 0)));
        $taxableBase = max(0.0, $cleanSubtotal - $cleanDiscount);
        $taxAmount = round($taxableBase * self::RATE, 0);

        return [
            'subtotal' => $cleanSubtotal,
            'discount_amount' => $cleanDiscount,
            'taxable_base' => $taxableBase,
            'tax_rate' => self::RATE,
            'tax_amount' => $taxAmount,
        ];
    }

    public function totalWithShipping(float $taxableBase, float $taxAmount, float $shippingCost): float
    {
        return max(0.0, $taxableBase + $taxAmount + max(0.0, $shippingCost));
    }
}
