<?php

namespace Database\Factories;

use App\Domain\Quota\Models\Quota;
use Illuminate\Database\Eloquent\Factories\Factory;

class QuotaFactory extends Factory
{
    protected $model = Quota::class;

    public function definition(): array
    {
        return [
            'date' => fake()->dateTimeBetween('today', '+2 weeks')->format('Y-m-d'),
            'quota_limit' => 50,
            'quota_used' => 0,
            'is_active' => true,
        ];
    }
}
