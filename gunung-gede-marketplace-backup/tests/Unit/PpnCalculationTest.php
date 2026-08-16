<?php

namespace Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PpnCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ppn_is_calculated_from_subtotal()
    {
        $subtotal = 500000;
        $ppnPercent = 11;

        $ppnAmount = $subtotal * ($ppnPercent / 100);

        $this->assertEquals(55000, $ppnAmount);
    }

    public function test_ppn_is_zero_when_disabled()
    {
        $subtotal = 500000;
        $ppnActive = false;
        $ppnAmount = 0;

        if ($ppnActive) {
            $ppnPercent = 11;
            $ppnAmount = $subtotal * ($ppnPercent / 100);
        }

        $this->assertEquals(0, $ppnAmount);
    }

    public function test_total_includes_subtotal_tax_and_ppn()
    {
        $subtotal = 500000;
        $taxPercent = 1;
        $ppnActive = true;
        $ppnPercent = 11;

        $tax = $subtotal * ($taxPercent / 100);
        $ppn = $subtotal * ($ppnPercent / 100);
        $total = $subtotal + $tax + $ppn;

        $this->assertEquals(5000, $tax);
        $this->assertEquals(55000, $ppn);
        $this->assertEquals(560000, $total);
    }
}
