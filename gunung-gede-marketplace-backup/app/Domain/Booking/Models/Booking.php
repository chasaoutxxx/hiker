<?php

namespace App\Domain\Booking\Models;

use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Auth\Models\User;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Package\Models\Package;
use App\Domain\Payment\Models\Payment;
use App\Domain\Review\Models\Review;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Finance\Models\BasecampRevenue;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    protected static function newFactory()
    {
        return \Database\Factories\BookingFactory::new();
    }

    const STATUS_PENDING = 'pending';
    const STATUS_MENUNGGU_KONFIRMASI = 'menunggu_konfirmasi';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_LUNAS = 'lunas';
    const STATUS_CHECKED_IN = 'checked_in';
    const STATUS_COMPLETED = 'completed';
    const STATUS_DITOLAK = 'ditolak';
    const STATUS_CANCELLED = 'cancelled';

    public function getStatusLabelAttribute(): string
    {
        return BookingStatus::tryFrom($this->status)?->label() ?? $this->status;
    }

    public function getCanCancelAttribute(): bool
    {
        return BookingStatus::tryFrom($this->status)?->isCancellable() ?? false;
    }

    public function getCanRescheduleAttribute(): bool
    {
        return BookingStatus::tryFrom($this->status)?->isRescheduleable() ?? false;
    }

    protected $fillable = [
        'uuid', 'booking_code', 'source', 'user_id', 'basecamp_id', 'package_id', 'group_size',
        'check_in_date', 'subtotal', 'unit_cost', 'discount', 'tax', 'ppn_amount', 'total_amount',
        'status', 'notes', 'created_by', 'updated_by',
        'cancelled_at', 'cancelled_by', 'cancellation_reason',
        'confirmed_by', 'confirmed_at',
        'rescheduled_to', 'rescheduled_at', 'reschedule_requested_to', 'reschedule_status', 'refund_amount', 'refunded_at',
        'refund_request_allowed',
        'cashback_used', 'cashback_earned',
        'is_basecamp_locked',
    ];

    protected $appends = ['total_participants', 'check_out_date', 'package_price', 'status_label', 'source_label', 'can_cancel', 'can_reschedule', 'can_pick_basecamp'];

    public function getSourceLabelAttribute(): string
    {
        return $this->source === 'mobile' ? 'App' : 'Web';
    }

    public function getCanPickBasecampAttribute(): bool
    {
        if ($this->is_basecamp_locked) {
            return false;
        }

        if ($this->relationLoaded('tickets') ? $this->tickets->isNotEmpty() : $this->tickets()->exists()) {
            return false;
        }

        return in_array($this->status, ['pending', 'menunggu_konfirmasi']);
    }

    protected function casts(): array
    {
        return [
            'check_in_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'ppn_amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'rescheduled_to' => 'date',
            'rescheduled_at' => 'datetime',
            'reschedule_requested_to' => 'date',
            'refund_request_allowed' => 'boolean',
            'refund_amount' => 'decimal:2',
            'refunded_at' => 'datetime',
            'is_basecamp_locked' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function basecamp()
    {
        return $this->belongsTo(Basecamp::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function members()
    {
        return $this->hasMany(BookingMember::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function revenue()
    {
        return $this->hasOne(BasecampRevenue::class);
    }

    public function rentals()
    {
        return $this->hasMany(BookingRental::class);
    }

    public function refundRequests()
    {
        return $this->hasMany(RefundRequest::class);
    }

    public function coupons()
    {
        return $this->hasMany(\App\Domain\Coupon\Models\BookingCoupon::class);
    }

    public function getTotalDiscountAttribute()
    {
        return $this->coupons->sum('discount_amount') + ($this->discount ?? 0);
    }

    public function getTotalParticipantsAttribute()
    {
        if (isset($this->attributes['members_count'])) {
            return (int)$this->attributes['members_count'];
        }
        return $this->relationLoaded('members') ? $this->members->count() : $this->members()->count();
    }

    public function getCheckOutDateAttribute()
    {
        if (!$this->check_in_date) return null;
        $days = $this->relationLoaded('package') ? ($this->package->duration_days ?? 1) : 1;
        return $this->check_in_date->copy()->addDays($days - 1);
    }

    public function getPackagePriceAttribute()
    {
        $memberCount = max(1, $this->total_participants);
        $packageSubtotal = (float)$this->subtotal - (float)$this->rentals->sum('subtotal');
        return $packageSubtotal / $memberCount;
    }

    public function getLeaderAttribute()
    {
        return $this->relationLoaded('members')
            ? $this->members->firstWhere('is_leader', true)
            : $this->members()->where('is_leader', true)->first();
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) $model->uuid = (string) \Illuminate\Support\Str::uuid();
            if (empty($model->booking_code)) {
                $model->booking_code = 'GGM-' . now()->format('ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6));
            }
        });
    }
}
