<?php

namespace App\Domain\Merchandise\Models;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MerchandiseOrder extends Model
{
    use SoftDeletes;

    protected $table = 'merchandise_orders';

    protected $fillable = [
        'user_id', 'order_code', 'total_amount', 'shipping_address', 'shipping_cost', 'courier', 'resi_number', 'status', 'payment_method', 'proof_of_transfer'
    ];

    protected $casts = [
        'total_amount' => 'float',
        'shipping_cost' => 'float'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(MerchandiseOrderItem::class, 'order_id');
    }
}
