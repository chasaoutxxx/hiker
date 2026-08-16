<?php

namespace Tests\Feature\Auth;

use App\Domain\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.recaptcha.secret' => null]);

        \App\Domain\Auth\Models\Role::forceCreate([
            'id' => 1,
            'name' => 'super_admin',
            'guard_name' => 'web',
            'description' => 'Super Admin',
            'is_system' => true
        ]);
        \App\Domain\Auth\Models\Role::forceCreate([
            'id' => 2,
            'name' => 'admin_basecamp',
            'guard_name' => 'web',
            'description' => 'Admin Basecamp',
            'is_system' => true
        ]);
        \App\Domain\Auth\Models\Role::forceCreate([
            'id' => 3,
            'name' => 'pendaki',
            'guard_name' => 'web',
            'description' => 'Pendaki',
            'is_system' => true
        ]);
    }

    /** @test */
    public function recaptcha_is_required_when_secret_is_configured()
    {
        config(['services.recaptcha.secret' => 'test-secret-key']);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'newuser2@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'phone' => '081234567890',
        ]);

        $response->assertSessionHasErrors('g-recaptcha-response');
    }

    /** @test */
    public function register_page_can_be_rendered()
    {
        $response = $this->get('/register');
        
        $response->assertStatus(200);
        $response->assertSee('Daftar');
    }

    /** @test */
    public function user_can_register_with_valid_data()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'newuser@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'phone' => '081234567890',
        ]);

        $response->assertRedirect('/dashboard');
        
        $this->assertDatabaseHas('users', [
            'email' => 'newuser@example.com',
            'name' => 'Test User',
        ]);
        
        $this->assertAuthenticatedAs(User::where('email', 'newuser@example.com')->first());
    }

    /** @test */
    public function name_is_required()
    {
        $response = $this->post('/register', [
            'name' => '',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('name');
    }

    /** @test */
    public function email_is_required()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => '',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('email');
    }

    /** @test */
    public function email_must_be_valid_format()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'not-an-email',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('email');
    }

    /** @test */
    public function email_must_be_unique()
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'existing@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('email');
    }

    /** @test */
    public function password_is_required()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertSessionHasErrors('password');
    }

    /** @test */
    public function password_must_be_at_least_8_characters()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Pass1!',
            'password_confirmation' => 'Pass1!',
        ]);

        $response->assertSessionHasErrors('password');
    }

    /** @test */
    public function password_must_contain_letters_and_numbers()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'passwordonly',
            'password_confirmation' => 'passwordonly',
        ]);

        $response->assertSessionHasErrors('password');
    }

    /** @test */
    public function password_must_be_confirmed()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'DifferentPassword123!',
        ]);

        $response->assertSessionHasErrors('password');
    }

    /** @test */
    public function name_cannot_contain_numbers()
    {
        $response = $this->post('/register', [
            'name' => 'Test User 123',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('name');
    }

    /** @test */
    public function phone_number_must_be_indonesian_format()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'phone' => '123', // Invalid format
        ]);

        $response->assertSessionHasErrors('phone');
    }

    /** @test */
    public function phone_number_accepts_valid_indonesian_formats()
    {
        $validFormats = [
            '081234567890',
            '62812345678',
            '+6281234567890',
        ];

        foreach ($validFormats as $phone) {
            \Illuminate\Support\Facades\Auth::logout();
            User::truncate(); // Clean up
            
            $response = $this->post('/register', [
                'name' => 'Test User',
                'email' => 'test' . rand(1000, 9999) . '@example.com',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'phone' => $phone,
            ]);

            $response->assertRedirect('/dashboard');
        }
    }
}
