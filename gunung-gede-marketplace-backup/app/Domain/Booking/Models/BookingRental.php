<?php

namespace App\Domain\Booking\Models;

use Illuminate\Database\Eloquent\Model;
use App\Domain\Basecamp\Models\RentalItem;

class BookingRental extends Model
{
    protected $table = 'booking_rentals';

    protected $fillable = [
        'booking_id',
        'rental_item_id',
        'quantity',
        'price_per_day',
        'duration_days',
        'subtotal',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price_per_day' => 'decimal:2',
        'duration_days' => 'integer',
        'subtotal' => 'decimal:2',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function rentalItem()
    {
        return $this->belongsTo(RentalItem::class);
    }
}
