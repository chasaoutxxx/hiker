<?php

namespace Database\Factories;

use App\Domain\Auth\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoleFactory extends Factory
{
    protected $model = Role::class;

    public function definition(): array
    {
        return [
            'name' => 'pendaki',
            'guard_name' => 'web',
            'description' => 'Pendaki',
            'is_system' => true,
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn(array $attrs) => [
            'name' => 'super_admin',
            'description' => 'Super Admin',
        ]);
    }

    public function adminBasecamp(): static
    {
        return $this->state(fn(array $attrs) => [
            'name' => 'admin_basecamp',
            'description' => 'Admin Basecamp',
        ]);
    }
}
