<?php

namespace App\Domain\Basecamp\Models;

use Illuminate\Database\Eloquent\Model;

class BasecampFacility extends Model
{
    protected $fillable = ['basecamp_id', 'facility_id', 'is_available', 'notes'];

    protected function casts(): array
    {
        return ['is_available' => 'boolean'];
    }
}