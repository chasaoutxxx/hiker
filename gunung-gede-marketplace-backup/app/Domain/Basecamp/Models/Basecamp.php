<?php

namespace App\Domain\Basecamp\Models;

use App\Domain\Auth\Models\User;
use App\Domain\Booking\Models\Booking;
use App\Domain\Package\Models\Package;
use App\Domain\Review\Models\Review;
use App\Domain\Trail\Models\Trail;
use App\Domain\Wishlist\Models\Wishlist;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Basecamp extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory()
    {
        return \Database\Factories\BasecampFactory::new();
    }

    protected $fillable = [
        'uuid', 'trail_id', 'owner', 'code', 'name', 'slug', 'description',
        'logo', 'cover_image', 'banner_image', 'address', 'latitude', 'longitude',
        'google_maps_url', 'phone', 'phone_owner', 'bank_name', 'account_number', 'account_holder', 'whatsapp', 'email', 'website', 'operating_hours',
        'check_in_instructions', 'rules', 'status', 'rejection_reason',
        'approved_at', 'approved_by', 'rating_average', 'rating_count',
        'total_bookings', 'total_revenue', 'view_count', 'is_active', 'is_featured', 'sort_order',
        'is_phone_active', 'is_whatsapp_active', 'is_email_active', 'is_website_active',
        'video_url', 'is_video_active', 'is_gallery_active',
    ];

    protected $hidden = [
        'bank_name', 'account_number', 'account_holder',
        'phone_owner', 'owner',
    ];

    protected function casts(): array
    {
        return [
            'operating_hours' => 'array',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'approved_at' => 'datetime',
            'is_phone_active' => 'boolean',
            'is_whatsapp_active' => 'boolean',
            'is_email_active' => 'boolean',
            'is_website_active' => 'boolean',
            'is_video_active' => 'boolean',
            'is_gallery_active' => 'boolean',
        ];
    }

    public function trail()
    {
        return $this->belongsTo(Trail::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function photos()
    {
        return $this->hasMany(BasecampPhoto::class);
    }

    public function videos()
    {
        return $this->hasMany(BasecampVideo::class);
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class, 'basecamp_facilities')
            ->withPivot(['is_available', 'notes'])->withTimestamps();
    }

    public function packages()
    {
        return $this->hasMany(Package::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function todayQuota()
    {
        return $this->hasOne(\App\Domain\Quota\Models\Quota::class)
            ->whereBetween('date', [
                \Carbon\Carbon::today()->startOfDay(),
                \Carbon\Carbon::today()->endOfDay(),
            ]);
    }

    public function recalculateRating(): void
    {
        $reviews = $this->reviews()->where('is_published', true)->get();
        $count = $reviews->count();
        $average = $count > 0 ? round($reviews->avg('rating'), 1) : 0.00;

        $this->update([
            'rating_count' => $count,
            'rating_average' => $average,
        ]);
    }

    public function users()
    {
        return $this->hasMany(User::class, 'basecamp_id');
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function rentalItems()
    {
        return $this->hasMany(\App\Domain\Basecamp\Models\RentalItem::class);
    }

    public function quotas()
    {
        return $this->hasMany(\App\Domain\Quota\Models\Quota::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true)->where('status', 'active')->where('is_active', true);
    }

    private static function normalizePhone(?string $phone): ?string
    {
        if (empty($phone)) return $phone;
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '62' . substr($phone, 1);
        }
        return $phone;
    }

    public function setPhoneAttribute(?string $value): void
    {
        $this->attributes['phone'] = self::normalizePhone($value);
    }

    public function setPhoneOwnerAttribute(?string $value): void
    {
        $this->attributes['phone_owner'] = self::normalizePhone($value);
    }

    public function setWhatsappAttribute(?string $value): void
    {
        $this->attributes['whatsapp'] = self::normalizePhone($value);
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) $model->uuid = (string) \Illuminate\Support\Str::uuid();
            if (empty($model->slug) && $model->name) $model->slug = \Illuminate\Support\Str::slug($model->name);
        });

        // Automatically generate 30 days of default daily quotas (15/day) on creation (except during automated tests)
        static::created(function ($model) {
            if (app()->runningUnitTests()) {
                return;
            }
            try {
                $defaultLimit = (int) \App\Domain\Settings\Models\Setting::getValue('default_daily_quota', 15);
                for ($i = 0; $i <= 30; $i++) {
                    $targetDate = \Carbon\Carbon::today()->addDays($i)->toDateString();
                    \App\Domain\Quota\Models\Quota::firstOrCreate(
                        [
                            'basecamp_id' => $model->id,
                            'date' => $targetDate,
                        ],
                        [
                            'quota_limit' => $defaultLimit,
                            'quota_used' => 0,
                            'is_active' => true,
                        ]
                    );
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Auto quota generation failed for Basecamp {$model->id}: " . $e->getMessage());
            }
        });

        // Clear cache and sync WA number on saved / deleted
        static::saved(function ($model) {
            \Illuminate\Support\Facades\Cache::forget('home_page_data_v6');
            \Illuminate\Support\Facades\Cache::forget('home_page_data');

            if (!empty($model->whatsapp)) {
                \App\Domain\Settings\Models\AdminContact::updateOrCreate(
                    [
                        'basecamp_id' => $model->id,
                        'label_type'  => 'whatsapp',
                        'type'        => 'whatsapp',
                    ],
                    [
                        'label'      => 'WA Basecamp: ' . $model->name,
                        'value'      => $model->whatsapp,
                        'is_active'  => $model->is_active && $model->status === 'active',
                    ]
                );
            }
        });

        static::deleted(function ($model) {
            \Illuminate\Support\Facades\Cache::forget('home_page_data_v6');
            \Illuminate\Support\Facades\Cache::forget('home_page_data');
        });
    }
}