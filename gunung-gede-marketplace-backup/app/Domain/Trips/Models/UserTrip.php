<?php

namespace App\Domain\Trips\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Domain\Auth\Models\User;

class UserTrip extends Model
{
    use HasFactory;

    protected $table = 'user_trips';

    protected $fillable = [
        'user_id',
        'trail_name',
        'start_time',
        'end_time',
        'total_distance_km',
        'elevation_gain',
        'elevation_loss',
        'avg_speed_kmh',
        'max_speed_kmh',
        'path_json',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'total_distance_km' => 'float',
        'elevation_gain' => 'float',
        'elevation_loss' => 'float',
        'avg_speed_kmh' => 'float',
        'max_speed_kmh' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
