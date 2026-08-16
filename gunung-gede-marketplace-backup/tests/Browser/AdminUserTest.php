<?php

namespace Tests\Browser;

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Models\Role;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AdminUserTest extends DuskTestCase
{
    protected User $admin;
    protected string $unique;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('email', 'superadmin@gedebooking.com')->firstOrFail();
        $this->unique = now()->format('YmdHis');
    }

    public function test_admin_can_create_user(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/users/create')
                    ->waitForText('Tambah User Baru')
                    ->type('name', 'Test User ' . $this->unique)
                    ->type('email', 'user_' . $this->unique . '@test.com')
                    ->type('phone', '081234567890')
                    ->type('password', 'password123')
                    ->type('password_confirmation', 'password123')
                    ->select('role_id', '1')
                    ->press('Simpan')
                    ->waitForText('User berhasil ditambahkan')
                    ->assertSee('User berhasil ditambahkan');
        });

        User::where('email', 'user_' . $this->unique . '@test.com')->delete();
    }

    public function test_admin_can_edit_user(): void
    {
        $role = Role::where('name', 'pendaki')->first();
        $user = User::create([
            'name' => 'Test Edit User ' . $this->unique,
            'email' => 'edit_' . $this->unique . '@test.com',
            'phone' => '081111111111',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/users/' . $user->id . '/edit')
                    ->waitForText('Edit User')
                    ->type('name', 'Test Edited User ' . $this->unique)
                    ->type('phone', '089999999999')
                    ->press('Simpan')
                    ->waitForText('User berhasil diperbarui')
                    ->assertSee('User berhasil diperbarui');
        });

        $user->delete();
    }

    public function test_admin_can_toggle_user_active(): void
    {
        $role = Role::where('name', 'pendaki')->first();
        $user = User::create([
            'name' => 'Test Toggle User ' . $this->unique,
            'email' => 'toggle_' . $this->unique . '@test.com',
            'phone' => '082222222222',
            'password' => bcrypt('password'),
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/users')
                    ->waitForText('Daftar User')
                    ->press('Nonaktifkan')
                    ->waitForDialog()
                    ->acceptDialog()
                    ->waitForText('Status user berhasil')
                    ->assertSee('Status user berhasil');
        });

        $user->delete();
    }
}