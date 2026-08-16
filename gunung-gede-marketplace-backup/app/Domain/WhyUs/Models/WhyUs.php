<?php

namespace App\Domain\WhyUs\Models;

use Illuminate\Database\Eloquent\Model;

class WhyUs extends Model
{
    protected $table = 'why_us';

    protected $fillable = [
        'title', 'description', 'icon', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::saved(function ($model) {
            \Illuminate\Support\Facades\Cache::forget('home_page_data_v6');
            \Illuminate\Support\Facades\Cache::forget('home_page_data');
        });

        static::deleted(function ($model) {
            \Illuminate\Support\Facades\Cache::forget('home_page_data_v6');
            \Illuminate\Support\Facades\Cache::forget('home_page_data');
        });
    }
}
