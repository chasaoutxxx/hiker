<?php

namespace App\Domain\Coupon\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = [
        'code', 'name', 'description', 'type', 'value',
        'min_order', 'max_discount', 'usage_limit', 'used_count',
        'is_active', 'starts_at', 'expires_at',
        'trail_id', 'basecamp_id'
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_order' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function isValid(): bool
    {
        if (!$this->is_active) return false;
        if ($this->usage_limit && $this->used_count >= $this->usage_limit) return false;
        if ($this->starts_at && now()->lt($this->starts_at)) return false;
        if ($this->expires_at && now()->gt($this->expires_at)) return false;
        return true;
    }

    public function applyDiscount($subtotal): float
    {
        if ($this->type === 'fixed') {
            return min((float) $this->value, $subtotal);
        }
        $discount = $subtotal * ((float) $this->value / 100);
        $maxDiscount = (float) $this->max_discount;
        if ($maxDiscount > 0) {
            $discount = min($discount, $maxDiscount);
        }
        return $discount;
    }

    public function trail()
    {
        return $this->belongsTo(\App\Domain\Trail\Models\Trail::class, 'trail_id');
    }

    public function basecamp()
    {
        return $this->belongsTo(\App\Domain\Basecamp\Models\Basecamp::class, 'basecamp_id');
    }
}
