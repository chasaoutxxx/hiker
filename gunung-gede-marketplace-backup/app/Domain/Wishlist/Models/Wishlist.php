<?php

namespace App\Domain\Wishlist\Models;

use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Model;

class Wishlist extends Model
{
    protected $fillable = ['user_id', 'basecamp_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function basecamp()
    {
        return $this->belongsTo(Basecamp::class);
    }
}