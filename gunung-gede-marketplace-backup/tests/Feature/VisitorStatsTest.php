<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\Role;
use App\Domain\Auth\Models\User;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitorStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_access_visitor_stats()
    {
        // Setup Roles
        $superAdminRole = Role::forceCreate([
            'id' => 1,
            'name' => 'super_admin',
            'guard_name' => 'web',
            'description' => 'Super Admin',
            'is_system' => true
        ]);
        
        $superAdmin = User::forceCreate([
            'name' => 'Super Admin',
            'email' => 'superadmin@example.com',
            'password' => bcrypt('password'),
            'phone' => '081111111111',
            'role_id' => $superAdminRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // Create some activities
        activity('login')->causedBy($superAdmin)->withProperties(['ip' => '127.0.0.1'])->log('Pengguna Super Admin berhasil login.');

        $response = $this->actingAs($superAdmin)
            ->get(route('admin.visitor-stats'));

        $response->assertStatus(200);
        $response->assertSee('Statistik Akses & Pengunjung');
        $response->assertSee('superadmin@example.com');
    }

    public function test_non_admin_cannot_access_visitor_stats()
    {
        $pendakiRole = Role::forceCreate([
            'id' => 3,
            'name' => 'pendaki',
            'guard_name' => 'web',
            'description' => 'Pendaki',
            'is_system' => true
        ]);
        
        $user = User::forceCreate([
            'name' => 'Normal User',
            'email' => 'user@example.com',
            'password' => bcrypt('password'),
            'phone' => '081222222222',
            'role_id' => $pendakiRole->id,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->get(route('admin.visitor-stats'));

        $response->assertStatus(403);
    }
}
