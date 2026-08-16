<?php

namespace App\Domain\Auth\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    protected static function newFactory()
    {
        return \Database\Factories\RoleFactory::new();
    }
    protected $fillable = ['name', 'guard_name', 'description', 'is_system'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}