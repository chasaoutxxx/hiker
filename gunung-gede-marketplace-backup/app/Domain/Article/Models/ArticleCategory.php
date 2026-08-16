<?php

namespace App\Domain\Article\Models;

use Illuminate\Database\Eloquent\Model;

class ArticleCategory extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function articles()
    {
        return $this->hasMany(Article::class, 'category_id');
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->slug) && $model->name) $model->slug = \Illuminate\Support\Str::slug($model->name);
        });
    }
}