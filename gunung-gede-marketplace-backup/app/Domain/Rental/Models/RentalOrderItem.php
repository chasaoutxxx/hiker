<?php

namespace App\Domain\Rental\Models;

use App\Domain\Admin\Models\AdminRentalAsset;
use Illuminate\Database\Eloquent\Model;

class RentalOrderItem extends Model
{
    protected $table = 'rental_order_items';

    protected $fillable = [
        'rental_order_id',
        'admin_rental_asset_id',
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

    public function order()
    {
        return $this->belongsTo(RentalOrder::class, 'rental_order_id');
    }

    public function asset()
    {
        return $this->belongsTo(AdminRentalAsset::class, 'admin_rental_asset_id');
    }
}
