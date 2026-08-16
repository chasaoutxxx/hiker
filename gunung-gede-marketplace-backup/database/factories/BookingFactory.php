<?php

namespace Database\Factories;

use App\Domain\Booking\Models\Booking;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    protected $model = Booking::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'booking_code' => 'GGM-' . strtoupper(\Illuminate\Support\Str::random(8)),
            'check_in_date' => fake()->dateTimeBetween('+1 week', '+1 month')->format('Y-m-d'),
            'subtotal' => fake()->randomFloat(2, 100000, 5000000),
            'tax' => fn(array $attrs) => $attrs['subtotal'] * 0.01,
            'ppn_amount' => 0,
            'total_amount' => fn(array $attrs) => $attrs['subtotal'] + $attrs['tax'],
            'status' => 'pending',
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn(array $attrs) => [
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn(array $attrs) => [
            'status' => 'completed',
        ]);
    }
}
