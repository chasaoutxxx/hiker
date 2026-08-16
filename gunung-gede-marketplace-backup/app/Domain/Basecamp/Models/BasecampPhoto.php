<?php

namespace App\Domain\Basecamp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BasecampPhoto extends Model
{
    use SoftDeletes;

    protected $fillable = ['uuid', 'basecamp_id', 'path', 'alt_text', 'caption', 'type', 'sort_order', 'is_cover'];

    protected function casts(): array
    {
        return ['is_cover' => 'boolean'];
    }

    public function basecamp()
    {
        return $this->belongsTo(Basecamp::class);
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) $model->uuid = (string) \Illuminate\Support\Str::uuid();
        });
    }
}