<?php

namespace App\Domain\Settings\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected static function newFactory()
    {
        return \Database\Factories\SettingFactory::new();
    }
    protected $fillable = ['key', 'value', 'type', 'group', 'description'];

    protected function casts(): array
    {
        return ['value' => 'string'];
    }

    private static function encryptedKeys(): array
    {
        return [
            'whatsapp_api_token',
            'whatsapp_webhook_secret',
            'telegram_bot_token',
            'ipaymu_secret_key',
            'ipaymu_sandbox_secret_key',
            'ipaymu_production_secret_key',
        ];
    }

    public static function isEncryptedKey(string $key): bool
    {
        return in_array($key, self::encryptedKeys(), true);
    }

    public function getValueAttribute($value): ?string
    {
        if ($value === null) return null;
        if ($this->key === null) return $value;
        if (!self::isEncryptedKey($this->key)) return $value;
        try {
            return decrypt($value);
        } catch (\Exception $e) {
            return $value;
        }
    }

    public function setValueAttribute($value): void
    {
        if ($value !== null && $this->key !== null && self::isEncryptedKey($this->key)) {
            $this->attributes['value'] = encrypt($value);
        } else {
            $this->attributes['value'] = $value;
        }
    }

    /**
     * Get setting value with caching (1 hour).
     */
    public static function getValue(string $key, $default = null)
    {
        return \Illuminate\Support\Facades\Cache::remember("setting:{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();
            return $setting?->value ?? $default;
        });
    }

    /**
     * Clear cache after setting is saved.
     */
    protected static function booted()
    {
        static::saved(function ($model) {
            \Illuminate\Support\Facades\Cache::forget("setting:{$model->key}");
            \Illuminate\Support\Facades\Cache::forget('api_home_data_v3');
            \Illuminate\Support\Facades\Cache::forget('api_platform_settings_v2');
            \Illuminate\Support\Facades\Cache::forget('api_auth_settings_v2');
            \Illuminate\Support\Facades\Cache::forget('home_page_data_v6');
            \Illuminate\Support\Facades\Cache::forget('home_page_data');
            \Illuminate\Support\Facades\Cache::forget('admin_dashboard_stats');
        });

        static::deleted(function ($model) {
            \Illuminate\Support\Facades\Cache::forget("setting:{$model->key}");
            \Illuminate\Support\Facades\Cache::forget('api_home_data_v3');
            \Illuminate\Support\Facades\Cache::forget('api_platform_settings_v2');
            \Illuminate\Support\Facades\Cache::forget('api_auth_settings_v2');
            \Illuminate\Support\Facades\Cache::forget('home_page_data_v6');
            \Illuminate\Support\Facades\Cache::forget('home_page_data');
            \Illuminate\Support\Facades\Cache::forget('admin_dashboard_stats');
        });
    }
}