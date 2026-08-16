<?php

namespace App\Domain\Package\Models;

use Illuminate\Database\Eloquent\Model;

class PackageFacility extends Model
{
    protected $fillable = ['package_id', 'facility_id', 'is_included', 'notes'];

    protected function casts(): array
    {
        return ['is_included' => 'boolean'];
    }
}