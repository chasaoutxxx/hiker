<?php

namespace App\Domain\Review\Models;

use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Auth\Models\User;
use App\Domain\Booking\Models\Booking;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'booking_id', 'user_id', 'basecamp_id', 'rating', 'comment',
        'reply', 'replied_at', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_published' => 'boolean',
            'replied_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function ($review) {
            $review->basecamp?->recalculateRating();
        });

        static::deleted(function ($review) {
            $review->basecamp?->recalculateRating();
        });
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function basecamp()
    {
        return $this->belongsTo(Basecamp::class);
    }
}