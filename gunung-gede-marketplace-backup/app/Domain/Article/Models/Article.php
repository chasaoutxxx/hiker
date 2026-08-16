<?php

namespace App\Domain\Article\Models;

use App\Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid', 'category_id', 'author_id', 'title', 'slug', 'content',
        'image', 'status', 'view_count', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'view_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function category()
    {
        return $this->belongsTo(ArticleCategory::class, 'category_id');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) $model->uuid = (string) \Illuminate\Support\Str::uuid();
            if (empty($model->slug) && $model->title) $model->slug = \Illuminate\Support\Str::slug($model->title);
        });
    }
}
