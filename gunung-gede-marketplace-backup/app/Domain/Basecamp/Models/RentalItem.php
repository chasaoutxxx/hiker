<?php

namespace App\Domain\Basecamp\Models;

use Illuminate\Database\Eloquent\Model;
use App\Domain\Booking\Models\BookingRental;

class RentalItem extends Model
{
    protected $table = 'rental_items';

    protected $fillable = [
        'basecamp_id',
        'name',
        'description',
        'price_per_day',
        'stock',
        'cover_image',
        'is_active',
    ];

    protected $casts = [
        'price_per_day' => 'decimal:2',
        'stock' => 'integer',
        'is_active' => 'boolean',
    ];

    public function basecamp()
    {
        return $this->belongsTo(Basecamp::class);
    }

    public function bookingRentals()
    {
        return $this->hasMany(BookingRental::class);
    }
}
