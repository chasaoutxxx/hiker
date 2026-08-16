<?php

namespace App\Domain\Trail\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrailPoint extends Model
{
    protected $fillable = [
        'trail_id', 'name', 'type', 'identifier',
        'latitude', 'longitude', 'elevation',
        'distance_from_basecamp', 'estimated_time',
        'description', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'elevation' => 'integer',
            'distance_from_basecamp' => 'float',
            'sort_order' => 'integer',
        ];
    }

    public function trail(): BelongsTo
    {
        return $this->belongsTo(Trail::class);
    }
}
