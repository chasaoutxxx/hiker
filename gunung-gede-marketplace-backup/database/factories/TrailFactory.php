<?php

namespace Database\Factories;

use App\Domain\Trail\Models\Trail;
use Illuminate\Database\Eloquent\Factories\Factory;

class TrailFactory extends Factory
{
    protected $model = Trail::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'code' => 'TRL-' . strtoupper(\Illuminate\Support\Str::random(4)),
            'name' => fake()->unique()->randomElement(['Cibodas', 'Gunung Putri', 'Selabintana', 'Salabintana']),
            'slug' => fn(array $attrs) => \Illuminate\Support\Str::slug($attrs['name']),
            'description' => fake()->paragraph(),
            'difficulty' => fake()->randomElement(['easy', 'moderate', 'hard', 'expert']),
            'distance_km' => fake()->randomFloat(1, 2, 15),
            'estimated_hours' => fake()->numberBetween(3, 12),
            'elevation_m' => fake()->numberBetween(1000, 3000),
            'temperature_min' => fake()->numberBetween(10, 18),
            'temperature_max' => fake()->numberBetween(18, 28),
            'is_active' => true,
        ];
    }
}
