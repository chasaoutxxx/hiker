<?php

namespace App\Domain\Admin\Models;

use Illuminate\Database\Eloquent\Model;

class AdminRentalAsset extends Model
{
    protected $table = 'admin_rental_assets';

    protected $fillable = [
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
}
