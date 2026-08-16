<?php

namespace App\Domain\Basecamp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BasecampVideo extends Model
{
    use SoftDeletes;

    protected $fillable = ['uuid', 'basecamp_id', 'path', 'url', 'thumbnail', 'title', 'description', 'duration', 'sort_order', 'is_featured'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean'];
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