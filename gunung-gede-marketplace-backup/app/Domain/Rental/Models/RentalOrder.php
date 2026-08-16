<?php

namespace App\Domain\Rental\Models;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;

class RentalOrder extends Model
{
    protected $table = 'rental_orders';

    protected $fillable = [
        'user_id',
        'uuid',
        'total_amount',
        'ppn_amount',
        'grand_total',
        'status',
        'proof_of_transfer',
        'paid_at',
        'start_date',
        'end_date',
        'notes',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'ppn_amount' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_at' => 'datetime',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($order) {
            if (empty($order->uuid)) {
                $order->uuid = (string) \Illuminate\Support\Str::uuid();
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(RentalOrderItem::class);
    }
}
