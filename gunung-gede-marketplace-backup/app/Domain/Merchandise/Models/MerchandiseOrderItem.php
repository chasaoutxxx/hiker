<?php

namespace App\Domain\Merchandise\Models;

use Illuminate\Database\Eloquent\Model;

class MerchandiseOrderItem extends Model
{
    protected $table = 'merchandise_order_items';

    protected $fillable = [
        'order_id', 'merchandise_id', 'quantity', 'price', 'size'
    ];

    protected $casts = [
        'price' => 'float',
        'quantity' => 'integer'
    ];

    public function merchandise()
    {
        return $this->belongsTo(Merchandise::class);
    }

    public function order()
    {
        return $this->belongsTo(MerchandiseOrder::class, 'order_id');
    }
}
