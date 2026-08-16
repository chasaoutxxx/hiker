<?php

namespace App\Domain\Settings\Models;

use Illuminate\Database\Eloquent\Model;

class AdminContact extends Model
{
    protected $fillable = ['type', 'label', 'label_type', 'basecamp_id', 'value', 'is_active', 'is_cs_online', 'is_hotline'];

    public function basecamp()
    {
        return $this->belongsTo(\App\Domain\Basecamp\Models\Basecamp::class);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_cs_online' => 'boolean',
            'is_hotline' => 'boolean',
        ];
    }

    public function setValueAttribute(?string $value): void
    {
        // Normalisasi nomor HP ke format 62xxx untuk type whatsapp
        if ($this->type === 'whatsapp' && !empty($value)) {
            $value = preg_replace('/\D/', '', $value);
            if (str_starts_with($value, '0')) {
                $value = '62' . substr($value, 1);
            }
        }
        $this->attributes['value'] = $value;
    }
}

