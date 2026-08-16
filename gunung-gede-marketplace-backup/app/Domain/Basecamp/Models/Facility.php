<?php

namespace App\Domain\Basecamp\Models;

use App\Domain\Package\Models\Package;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Facility extends Model
{
    use SoftDeletes;

    protected $fillable = ['uuid', 'code', 'name', 'slug', 'icon', 'description', 'category', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function basecamps()
    {
        return $this->belongsToMany(Basecamp::class, 'basecamp_facilities')
            ->withPivot(['is_available', 'notes'])->withTimestamps();
    }

    public function packages()
    {
        return $this->belongsToMany(Package::class, 'package_facilities')
            ->withPivot(['is_included', 'notes'])->withTimestamps();
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) $model->uuid = (string) \Illuminate\Support\Str::uuid();
            if (empty($model->slug) && $model->name) $model->slug = \Illuminate\Support\Str::slug($model->name);
            if (empty($model->code)) {
                $model->code = 'FAC-' . strtoupper(\Illuminate\Support\Str::random(6));
            }
        });
    }
}