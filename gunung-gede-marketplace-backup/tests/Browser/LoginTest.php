<?php

namespace Tests\Browser;

use App\Domain\Auth\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class LoginTest extends DuskTestCase
{
    public function test_admin_can_login(): void
    {
        $user = User::where('email', 'superadmin@gedebooking.com')->first();
        if (!$user) {
            $this->markTestSkipped('Super admin user not found. Seed the database first.');
            return;
        }

        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit('/login')
                    ->waitForText('Masuk')
                    ->type('email', $user->email)
                    ->type('password', 'password')
                    ->press('Masuk')
                    ->waitForLocation('/admin/dashboard')
                    ->assertSee('Ringkasan Marketplace');
        });
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                    ->type('email', 'superadmin@gedebooking.com')
                    ->type('password', 'wrongpassword')
                    ->press('Masuk')
                    ->waitForText('Email atau password')
                    ->assertSee('Email atau password');
        });
    }

    public function test_login_fails_with_empty_fields(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                    ->press('Masuk')
                    ->waitForText('Email atau password')
                    ->assertSee('Email atau password');
        });
    }

    public function test_user_can_logout(): void
    {
        $user = User::where('email', 'superadmin@gedebooking.com')->first();
        if (!$user) {
            $this->markTestSkipped('User not found');
            return;
        }

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                    ->visit('/admin/dashboard')
                    ->waitForText('Ringkasan')
                    ->click('#logoutButton')
                    ->waitForLocation('/')
                    ->assertGuest();
        });
    }
}