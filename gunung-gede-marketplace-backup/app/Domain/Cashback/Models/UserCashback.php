<?php
namespace App\Domain\Cashback\Models;

use Illuminate\Database\Eloquent\Model;

class UserCashback extends Model
{
    protected $table = 'user_cashbacks';

    protected $fillable = [
        'user_id', 'amount', 'type', 'description', 'booking_id', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function scopeBalance($query, $userId)
    {
        $earn = (clone $query)->where('user_id', $userId)->activeEarn()->sum('amount');
        $use = (clone $query)->where('user_id', $userId)->where('type', 'use')->sum('amount');
        return (int) ($earn - abs($use));
    }

    /**
     * Earn rows that are still valid (no expiry or not yet expired).
     */
    public function scopeActiveEarn($query)
    {
        return $query->where('type', 'earn')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    /**
     * Centralized spendable balance. Shared by web + API booking/withdrawal checks.
     */
    public static function availableBalance(int $userId): int
    {
        $earn = static::where('user_id', $userId)->activeEarn()->sum('amount');
        $use = static::where('user_id', $userId)->where('type', 'use')->sum('amount');
        return (int) ($earn - abs($use));
    }
}
