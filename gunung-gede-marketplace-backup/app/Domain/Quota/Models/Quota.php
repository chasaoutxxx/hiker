<?php

namespace App\Domain\Quota\Models;

use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Package\Models\Package;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Domain\Settings\Models\Setting;

class Quota extends Model
{
    use HasFactory;

    protected static function newFactory()
    {
        return \Database\Factories\QuotaFactory::new();
    }
    protected $fillable = [
        'basecamp_id', 'date', 'quota_limit', 'quota_used', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function basecamp()
    {
        return $this->belongsTo(Basecamp::class);
    }

    public function getAvailableQuotaAttribute()
    {
        return $this->quota_limit - $this->quota_used;
    }

    public function scopeAvailable($query)
    {
        return $query->where('is_active', true);
    }

    public static function getOrCreateForDate($basecampId, $date, $defaultLimit = 15)
    {
        $dateStr = \Carbon\Carbon::parse($date)->toDateString();
        $dateStart = \Carbon\Carbon::parse($dateStr)->startOfDay();

        $quota = self::where('basecamp_id', $basecampId)
            ->whereBetween('date', [$dateStart, $dateStart->copy()->endOfDay()])
            ->first();

        if (!$quota) {
            $basecampExists = \App\Domain\Basecamp\Models\Basecamp::where('id', $basecampId)->exists();
            if ($basecampExists) {
                try {
                    $quota = self::create([
                        'basecamp_id' => $basecampId,
                        'date' => $dateStr,
                        'quota_limit' => $defaultLimit,
                        'quota_used' => 0,
                        'is_active' => true,
                    ]);
                } catch (\Throwable $e) {
                    $quota = self::where('basecamp_id', $basecampId)
                        ->whereBetween('date', [$dateStart, $dateStart->copy()->endOfDay()])
                        ->first();
                }
            }
        }

        return $quota;
    }

    public static function getOrCreateForDateLocked($basecampId, $date, $defaultLimit = null)
    {
        $dateStr = \Carbon\Carbon::parse($date)->toDateString();
        $dateStart = \Carbon\Carbon::parse($dateStr)->startOfDay();

        $quota = self::where('basecamp_id', $basecampId)
            ->whereBetween('date', [$dateStart, $dateStart->copy()->endOfDay()])
            ->lockForUpdate()
            ->first();

        if (!$quota) {
            $basecampExists = \App\Domain\Basecamp\Models\Basecamp::where('id', $basecampId)->exists();
            if ($basecampExists) {
                if ($defaultLimit === null) {
                    $defaultLimit = (int) Setting::getValue('default_daily_quota', 15);
                }
                try {
                    self::create([
                        'basecamp_id' => $basecampId,
                        'date' => $dateStr,
                        'quota_limit' => $defaultLimit,
                        'quota_used' => 0,
                        'is_active' => true,
                    ]);
                } catch (\Throwable $e) {
                    // Ignore duplicate key or other errors
                }

                $quota = self::where('basecamp_id', $basecampId)
                    ->whereBetween('date', [$dateStart, $dateStart->copy()->endOfDay()])
                    ->lockForUpdate()
                    ->first();
            }
        }

        return $quota;
    }
}