<?php
namespace App\Domain\Tracking\Models;

use Illuminate\Database\Eloquent\Model;

class UserTracking extends Model
{
    protected $table = 'user_tracking';

    protected $fillable = [
        'user_id', 'booking_id', 'latitude', 'longitude',
        'altitude', 'speed', 'captured_at',
    ];

    protected $casts = [
        'captured_at' => 'datetime',
    ];
}
