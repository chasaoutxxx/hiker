<?php

namespace App\Domain\Merchandise\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Merchandise extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'merchandises';

    protected $fillable = [
        'name', 'slug', 'description', 'price', 'stock', 'cover_image', 'is_active', 'sort_order'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'float',
        'stock' => 'integer',
        'sort_order' => 'integer'
    ];
}
