<?php

namespace Database\Factories;

use App\Domain\Basecamp\Models\Basecamp;
use Illuminate\Database\Eloquent\Factories\Factory;

class BasecampFactory extends Factory
{
    protected $model = Basecamp::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'code' => 'BC-' . strtoupper(\Illuminate\Support\Str::random(6)),
            'name' => fake()->company() . ' Basecamp',
            'slug' => fn(array $attrs) => \Illuminate\Support\Str::slug($attrs['name']),
            'description' => fake()->paragraph(),
            'status' => 'active',
            'phone' => fake()->phoneNumber(),
            'whatsapp' => fake()->phoneNumber(),
            'rating_average' => fake()->randomFloat(2, 3, 5),
            'rating_count' => fake()->numberBetween(0, 100),
        ];
    }
}
