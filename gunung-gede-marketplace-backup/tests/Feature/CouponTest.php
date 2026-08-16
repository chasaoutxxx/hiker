<?php

namespace Tests\Feature;

use App\Domain\Coupon\Models\Coupon;
use App\Domain\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponTest extends TestCase
{
    use RefreshDatabase;

    public function test_coupon_is_valid_when_active()
    {
        $coupon = Coupon::create([
            'code' => 'DISKON50',
            'name' => 'Diskon 50%',
            'type' => 'percentage',
            'value' => 50,
            'is_active' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);

        $this->assertTrue($coupon->isValid());
    }

    public function test_coupon_is_invalid_when_expired()
    {
        $coupon = Coupon::create([
            'code' => 'EXPIRED',
            'name' => 'Expired Coupon',
            'type' => 'percentage',
            'value' => 20,
            'is_active' => true,
            'starts_at' => now()->subMonths(2),
            'expires_at' => now()->subMonth(),
        ]);

        $this->assertFalse($coupon->isValid());
    }

    public function test_coupon_is_invalid_when_inactive()
    {
        $coupon = Coupon::create([
            'code' => 'INACTIVE',
            'name' => 'Inactive Coupon',
            'type' => 'fixed',
            'value' => 50000,
            'is_active' => false,
        ]);

        $this->assertFalse($coupon->isValid());
    }

    public function test_percentage_discount_is_calculated_correctly()
    {
        $coupon = Coupon::create([
            'code' => 'PCT20',
            'name' => '20% Off',
            'type' => 'percentage',
            'value' => 20,
            'is_active' => true,
        ]);

        $discount = $coupon->applyDiscount(100000);
        $this->assertEquals(20000, $discount);
    }

    public function test_percentage_discount_respects_max_discount()
    {
        $coupon = Coupon::create([
            'code' => 'PCT20MAX',
            'name' => '20% Off Max 15rb',
            'type' => 'percentage',
            'value' => 20,
            'max_discount' => 15000,
            'is_active' => true,
        ]);

        $discount = $coupon->applyDiscount(100000);
        $this->assertEquals(15000, $discount);
    }

    public function test_fixed_discount_is_calculated_correctly()
    {
        $coupon = Coupon::create([
            'code' => 'FIX50',
            'name' => 'Rp 50.000 Off',
            'type' => 'fixed',
            'value' => 50000,
            'is_active' => true,
        ]);

        $discount = $coupon->applyDiscount(100000);
        $this->assertEquals(50000, $discount);
    }

    public function test_fixed_discount_does_not_exceed_subtotal()
    {
        $coupon = Coupon::create([
            'code' => 'FIX200',
            'name' => 'Rp 200.000 Off',
            'type' => 'fixed',
            'value' => 200000,
            'is_active' => true,
        ]);

        $discount = $coupon->applyDiscount(50000);
        $this->assertEquals(50000, $discount);
    }

    public function test_coupon_usage_limit()
    {
        $coupon = Coupon::create([
            'code' => 'LIMIT10',
            'name' => 'Limited 10',
            'type' => 'fixed',
            'value' => 10000,
            'usage_limit' => 10,
            'used_count' => 10,
            'is_active' => true,
        ]);

        $this->assertFalse($coupon->isValid());
    }
}
