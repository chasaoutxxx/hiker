<?php

namespace Database\Factories;

use App\Domain\Package\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

class PackageFactory extends Factory
{
    protected $model = Package::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'code' => 'PKG-' . strtoupper(\Illuminate\Support\Str::random(6)),
            'name' => fake()->randomElement(['Paket Reguler', 'Paket Hemat', 'Paket Lengkap', 'Open Trip', 'Private Trip']),
            'slug' => fn(array $attrs) => \Illuminate\Support\Str::slug($attrs['name']),
            'type' => fake()->randomElement(['reguler', 'hemat', 'lengkap', 'open_trip', 'private_trip']),
            'price' => fake()->randomFloat(2, 100000, 1000000),
            'min_participants' => 1,
            'max_participants' => 10,
            'duration_days' => fake()->numberBetween(1, 3),
            'is_active' => true,
        ];
    }
}
