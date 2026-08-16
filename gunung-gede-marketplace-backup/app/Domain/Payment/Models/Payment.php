<?php

namespace App\Domain\Payment\Models;

use App\Domain\Booking\Models\Booking;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'uuid', 'payment_code', 'booking_id', 'payment_method', 'payment_gateway',
        'transaction_id', 'amount', 'status', 'payment_details', 'proof_of_transfer',
        'paid_at', 'expired_at', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_details' => 'array',
            'paid_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) $model->uuid = (string) \Illuminate\Support\Str::uuid();
            if (empty($model->payment_code)) {
                $model->payment_code = 'PAY-' . strtoupper(\Illuminate\Support\Str::random(10));
            }
        });
    }
}