<?php

namespace App\Domain\Auth\Models;

use App\Domain\Booking\Models\Booking;
use App\Domain\Review\Models\Review;
use App\Domain\Wishlist\Models\Wishlist;
use App\Domain\Notification\Models\Notification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, LogsActivity, MustVerifyEmailTrait;

    protected static function newFactory()
    {
        return \Database\Factories\UserFactory::new();
    }

    protected $fillable = [
        'uuid', 'role_id', 'basecamp_id', 'name', 'email', 'password',
        'phone', 'nik', 'address', 'date_of_birth', 'gender',
        'avatar', 'ktp_path', 'health_certificate_path',
        'emergency_contact_name', 'emergency_contact_phone',
        'emergency_contact_relation', 'is_active',
        'notif_in_app', 'notif_email', 'notif_whatsapp',
        'last_login_at', 'last_login_ip',
        'instagram', 'bank_name', 'bank_account', 'bank_holder',
        'google_id', 'referral_code', 'referred_by_id',
    ];

    protected $attributes = [
        'notif_email' => true,
    ];

    protected $hidden = [
        'password', 'remember_token',
        'google_id', 'bank_name', 'bank_account', 'bank_holder',
        'last_login_ip',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'notif_in_app' => 'boolean',
            'notif_email' => 'boolean',
            'notif_whatsapp' => 'boolean',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function basecamp()
    {
        return $this->belongsTo(\App\Domain\Basecamp\Models\Basecamp::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    public function hasRole(string $name): bool
    {
        return $this->role?->name === $name;
    }

    public static function findByLoginIdentifier(string $identifier): ?self
    {
        $normalized = trim($identifier);
        if ($normalized === '') {
            return null;
        }

        // Check if it looks like a phone number (mostly digits)
        $digitsOnly = preg_replace('/[^0-9]/', '', $normalized);
        if (strlen($digitsOnly) >= 10) {
            $normalizedPhone = self::normalizePhone($normalized);
            $user = static::query()->where('phone', $normalizedPhone)->first();
            if ($user) return $user;
            
            // Fallback: also try without normalization just in case older records exist
            $user = static::query()->where('phone', $digitsOnly)->first();
            if ($user) return $user;
        }

        // If not found by phone, try by email
        return static::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($normalized)])->first();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function downlines()
    {
        return $this->hasMany(User::class, 'referred_by_id');
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by_id');
    }

    public function isAdminBasecamp(): bool
    {
        return $this->hasRole('admin_basecamp');
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('super_admin') || $this->hasRole('admin_basecamp');
    }

    public function isPendaki(): bool
    {
        return $this->hasRole('pendaki');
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

    public function setEmergencyContactPhoneAttribute(?string $value): void
    {
        $this->attributes['emergency_contact_phone'] = self::normalizePhone($value);
    }

    public static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) \Illuminate\Support\Str::uuid();
            }
        });
    }
}
