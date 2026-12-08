<?php

namespace Tests\Unit;

use App\Services\TaxService;
use PHPUnit\Framework\TestCase;

class TaxServiceTest extends TestCase
{
    public function test_calculates_half_percent_tax_on_subtotal(): void
    {
        $service = new TaxService();
        $result = $service->calculate(100000);

        $this->assertSame(100000.0, $result['subtotal']);
        $this->assertSame(0.0, $result['discount_amount']);
        $this->assertSame(100000.0, $result['taxable_base']);
        $this->assertSame(0.005, $result['tax_rate']);
        $this->assertSame(500.0, $result['tax_amount']);
        $this->assertSame(104500.0, $service->totalWithShipping($result['taxable_base'], $result['tax_amount'], 4000));
    }

    public function test_applies_discount_before_tax_and_excludes_shipping(): void
    {
        $service = new TaxService();
        $result = $service->calculate(120000, 20000);

        $this->assertSame(100000.0, $result['taxable_base']);
        $this->assertSame(500.0, $result['tax_amount']);
        $this->assertSame(104500.0, $service->totalWithShipping($result['taxable_base'], $result['tax_amount'], 4000));
    }
}
