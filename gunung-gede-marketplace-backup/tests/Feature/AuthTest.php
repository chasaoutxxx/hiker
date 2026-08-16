<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\Role;
use App\Domain\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.recaptcha.secret' => null]);
    }

    public function test_guest_can_view_login_page()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_guest_can_view_register_page()
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
    }

    public function test_user_can_register()
    {
        Role::create(['name' => 'pendaki', 'guard_name' => 'web', 'description' => 'Pendaki', 'is_system' => true]);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect();

        $role = Role::where('name', 'pendaki')->first();
        $this->assertNotNull($role);

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'role_id' => $role->id,
        ]);
    }

    public function test_user_can_login()
    {
        $role = Role::factory()->create(['name' => 'pendaki']);
        $user = User::factory()->pendaki()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_user_can_login_with_case_insensitive_email()
    {
        $role = Role::factory()->create(['name' => 'pendaki']);
        $user = User::factory()->pendaki()->create([
            'email' => 'Test@Example.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_user_can_login_with_email_alias()
    {
        $role = Role::factory()->create(['name' => 'admin_basecamp']);
        $user = User::factory()->create([
            'email' => 'owner_putri@gede.com',
            'password' => Hash::make('password'),
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'owner_putri@gede.com',
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_user_cannot_login_with_invalid_credentials()
    {
        $response = $this->post('/login', [
            'email' => 'nonexistent@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_authenticated_user_can_logout()
    {
        $user = User::factory()->pendaki()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }
}
