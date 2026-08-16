<?php

namespace Database\Factories;

use App\Domain\Auth\Models\Role;
use App\Domain\Auth\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        $role = Role::where('name', 'pendaki')->first() ?: Role::forceCreate([
            'id' => 3,
            'name' => 'pendaki',
            'guard_name' => 'web',
            'description' => 'Pendaki',
            'is_system' => true
        ]);

        return [
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'role_id' => $role->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => fake()->phoneNumber(),
            'nik' => fake()->unique()->numerify('################'),
            'gender' => fake()->randomElement(['male', 'female']),
            'is_active' => true,
            'notif_in_app' => true,
            'notif_email' => false,
            'notif_whatsapp' => false,
        ];
    }

    public function pendaki(): static
    {
        return $this->state(fn(array $attrs) => []);
    }

    public function superAdmin(): static
    {
        return $this->state(function (array $attrs) {
            $role = Role::where('name', 'super_admin')->first() ?: Role::forceCreate([
                'id' => 1,
                'name' => 'super_admin',
                'guard_name' => 'web',
                'description' => 'Super Admin',
                'is_system' => true
            ]);
            return ['role_id' => $role->id];
        });
    }

    public function adminBasecamp(): static
    {
        return $this->state(function (array $attrs) {
            $role = Role::where('name', 'admin_basecamp')->first() ?: Role::forceCreate([
                'id' => 2,
                'name' => 'admin_basecamp',
                'guard_name' => 'web',
                'description' => 'Admin Basecamp',
                'is_system' => true
            ]);
            return ['role_id' => $role->id];
        });
    }
}
