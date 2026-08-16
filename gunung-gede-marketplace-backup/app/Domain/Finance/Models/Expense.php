<?php

namespace App\Domain\Finance\Models;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'description', 'amount', 'category', 'expense_date', 'notes', 'created_by', 'basecamp_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function basecamp()
    {
        return $this->belongsTo(\App\Domain\Basecamp\Models\Basecamp::class);
    }
}
