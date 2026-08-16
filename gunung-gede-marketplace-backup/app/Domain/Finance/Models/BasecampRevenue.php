<?php

namespace App\Domain\Finance\Models;

use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Booking\Models\Booking;
use Illuminate\Database\Eloquent\Model;

class BasecampRevenue extends Model
{
    protected $fillable = [
        'basecamp_id', 'booking_id', 'amount', 'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    public function basecamp()
    {
        return $this->belongsTo(Basecamp::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}
