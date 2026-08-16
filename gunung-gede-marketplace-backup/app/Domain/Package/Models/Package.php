<?php

namespace App\Domain\Package\Models;

use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Basecamp\Models\Facility;
use App\Domain\Booking\Models\Booking;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory()
    {
        return \Database\Factories\PackageFactory::new();
    }

    protected $fillable = [
        'uuid', 'basecamp_id', 'code', 'name', 'slug', 'description', 'type',
        'price', 'original_price', 'discount_price', 'min_participants', 'max_participants',
        'duration_days', 'duration_nights', 'includes', 'excludes', 'itinerary',
        'terms_conditions', 'cover_image', 'is_active', 'is_featured', 'sort_order',
        'available_from', 'available_until',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'original_price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'includes' => 'array',
            'excludes' => 'array',
            'itinerary' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'available_from' => 'date',
            'available_until' => 'date',
        ];
    }

    public function basecamp()
    {
        return $this->belongsTo(Basecamp::class);
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class, 'package_facilities')
            ->withPivot(['is_included', 'notes'])->withTimestamps();
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getFinalPriceAttribute()
    {
        return $this->discount_price ?? $this->price;
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) $model->uuid = (string) \Illuminate\Support\Str::uuid();
            if (empty($model->slug) && $model->name) $model->slug = \Illuminate\Support\Str::slug($model->name);
            if (empty($model->code)) {
                $model->code = 'PKG-' . strtoupper(\Illuminate\Support\Str::random(6));
            }
        });
    }
}
