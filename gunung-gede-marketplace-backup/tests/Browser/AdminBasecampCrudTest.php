<?php

namespace Tests\Browser;

use App\Domain\Auth\Models\User;
use App\Domain\Basecamp\Models\Basecamp;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AdminBasecampCrudTest extends DuskTestCase
{
    protected User $admin;
    protected string $unique;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('email', 'superadmin@gedebooking.com')->firstOrFail();
        $this->unique = 'test_' . now()->format('YmdHis');
    }

    public function test_admin_can_create_basecamp(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/basecamps/create')
                    ->waitForText('Tambah Basecamp Baru')

                    // Isi form
                    ->select('trail_id', '1')
                    ->type('code', 'BC-' . $this->unique)
                    ->type('name', 'Test Basecamp ' . $this->unique)
                    ->type('owner', 'Test Owner')
                    ->type('description', 'Basecamp test untuk E2E testing')

                    // Kontak
                    ->type('phone', '081234567890')
                    ->type('email', $this->unique . '@test.com')
                    ->type('address', 'Jl. Test No. 123, Cianjur')

                    // Koordinat
                    ->type('latitude', '-6.7897')
                    ->type('longitude', '106.9792')

                    // Submit
                    ->press('Simpan Basecamp')
                    ->waitForText('Basecamp berhasil ditambahkan')
                    ->assertSee('Basecamp berhasil ditambahkan');
        });
    }

    public function test_admin_can_edit_basecamp(): void
    {
        $basecamp = Basecamp::create([
            'trail_id' => 1,
            'code' => 'BC-EDIT-' . $this->unique,
            'name' => 'Test Basecamp Edit ' . $this->unique,
            'slug' => 'test-basecamp-edit-' . $this->unique,
            'description' => 'Before edit',
            'address' => 'Alamat lama',
            'phone' => '081111111111',
            'email' => $this->unique . '@edit.com',
            'latitude' => '-6.78',
            'longitude' => '106.97',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($basecamp) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/basecamps/' . $basecamp->id . '/edit')
                    ->waitForText('Edit Mitra Basecamp')
                    ->type('name', 'Test Basecamp Edited ' . $this->unique)
                    ->type('description', 'After edit - description updated')
                    ->press('Simpan Perubahan')
                    ->waitForText('Basecamp berhasil diperbarui')
                    ->assertSee('Basecamp berhasil diperbarui');
        });

        $basecamp->delete();
    }

    public function test_admin_can_delete_basecamp(): void
    {
        $basecamp = Basecamp::create([
            'trail_id' => 1,
            'code' => 'BC-DEL-' . $this->unique,
            'name' => 'Test Basecamp Delete ' . $this->unique,
            'slug' => 'test-basecamp-delete-' . $this->unique,
            'description' => 'To be deleted',
            'address' => 'Alamat delete',
            'phone' => '082222222222',
            'email' => $this->unique . '@delete.com',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($basecamp) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/basecamps')
                    ->waitForText('Daftar Mitra Basecamp')
                    ->press('Hapus')
                    ->waitForDialog()
                    ->acceptDialog()
                    ->waitForText('berhasil dihapus')
                    ->assertSee('berhasil dihapus');
        });
    }

    public function test_basecamp_list_shows_data(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/basecamps')
                    ->waitForText('Daftar Mitra Basecamp')
                    ->assertPresent('table')
                    ->assertSee('Basecamp');
        });
    }
}