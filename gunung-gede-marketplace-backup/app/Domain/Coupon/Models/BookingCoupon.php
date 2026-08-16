<?php

namespace App\Domain\Coupon\Models;

use Illuminate\Database\Eloquent\Model;

class BookingCoupon extends Model
{
    protected $fillable = ['booking_id', 'coupon_id', 'discount_amount'];

    public function booking()
    {
        return $this->belongsTo(\App\Domain\Booking\Models\Booking::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }
}
