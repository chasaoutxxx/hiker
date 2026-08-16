<?php

namespace App\Domain\Trail\Models;

use App\Domain\Basecamp\Models\Basecamp;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trail extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory()
    {
        return \Database\Factories\TrailFactory::new();
    }

    protected $fillable = [
        'uuid', 'code', 'name', 'slug', 'description', 'cover_image',
        'latitude', 'longitude', 'google_maps_url', 'starting_point',
        'ending_point', 'distance_km', 'estimated_hours', 'difficulty',
        'route_description', 'highlights', 'precautions', 'sort_order', 'is_active',
        'gallery_images', 'elevation_m', 'temperature_min', 'temperature_max',
        'route_color', 'route_stroke_width',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'gallery_images' => 'array',
            'elevation_m' => 'integer',
            'temperature_min' => 'integer',
            'temperature_max' => 'integer',
            'route_color' => 'string',
            'route_stroke_width' => 'integer',
        ];
    }

    public function basecamps()
    {
        return $this->hasMany(Basecamp::class);
    }

    public function points()
    {
        return $this->hasMany(TrailPoint::class)->orderBy('sort_order');
    }

    public function routes()
    {
        return $this->hasMany(TrailRoute::class)->orderBy('sort_order');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) $model->uuid = (string) \Illuminate\Support\Str::uuid();
            if (empty($model->slug) && $model->name) $model->slug = \Illuminate\Support\Str::slug($model->name);
        });
        static::saved(function () {
            \Illuminate\Support\Facades\Cache::forget('home_page_data');
            \Illuminate\Support\Facades\Cache::forget('home_page_data_v6');
        });
        static::deleted(function () {
            \Illuminate\Support\Facades\Cache::forget('home_page_data');
            \Illuminate\Support\Facades\Cache::forget('home_page_data_v6');
        });
    }
}