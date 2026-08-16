<?php

namespace App\Domain\Ticket\Models;

use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Models\BookingMember;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $fillable = [
        'uuid', 'ticket_code', 'booking_id', 'booking_member_id',
        'status', 'checked_in_at', 'checked_in_by', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
        ];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function member()
    {
        return $this->belongsTo(BookingMember::class, 'booking_member_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) $model->uuid = (string) \Illuminate\Support\Str::uuid();
            if (empty($model->ticket_code)) {
                $model->ticket_code = 'TIX-' . strtoupper(\Illuminate\Support\Str::random(10));
            }
        });
    }
}