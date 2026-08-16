<?php

namespace Tests\Browser;

use App\Domain\Auth\Models\User;
use App\Domain\Package\Models\Package;
use App\Domain\Basecamp\Models\Basecamp;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AdminPackageTest extends DuskTestCase
{
    protected User $admin;
    protected string $unique;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('email', 'superadmin@gedebooking.com')->firstOrFail();
        $this->unique = now()->format('YmdHis');
    }

    public function test_admin_can_create_package(): void
    {
        $basecamp = Basecamp::first();

        $this->browse(function (Browser $browser) use ($basecamp) {
            $browser->loginAs($this->admin)

                // Navigasi ke package via switch basecamp
                ->visit('/admin/switch-basecamp')
                ->waitForText('Dashboard Basecamp')

                // Klik menu Paket
                ->clickLink('Paket Layanan')
                ->waitForText('Daftar Paket Layanan')

                // Klik Tambah Paket
                ->clickLink('Tambah Paket')
                ->waitForText('Tambah Paket Baru')

                // Isi form
                ->type('name', 'Paket Test Reguler ' . $this->unique)
                ->select('type', 'reguler')
                ->type('price', '50000')
                ->type('min_participants', '2')
                ->type('max_participants', '10')
                ->type('description', 'Paket reguler untuk E2E testing')

                // Submit
                ->press('Simpan Paket')
                ->waitForText('Paket berhasil ditambahkan')
                ->assertSee('Paket berhasil ditambahkan');
        });

        // Cleanup
        Package::where('name', 'like', 'Paket Test Reguler ' . $this->unique)->delete();
    }

    public function test_admin_can_edit_package(): void
    {
        $basecamp = Basecamp::first();
        $package = Package::create([
            'basecamp_id' => $basecamp->id,
            'name' => 'Paket Test Edit ' . $this->unique,
            'type' => 'reguler',
            'price' => 75000,
            'min_participants' => 2,
            'max_participants' => 8,
            'description' => 'Before edit',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($basecamp, $package) {
            $browser->loginAs($this->admin)
                    ->visit('/basecamp/packages/' . $package->id . '/edit')
                    ->waitForText('Edit Paket')
                    ->type('price', '80000')
                    ->type('description', 'After edit - E2E test')
                    ->press('Simpan Paket')
                    ->waitForText('berhasil diperbarui')
                    ->assertSee('berhasil diperbarui');
        });

        $package->delete();
    }

    public function test_admin_can_delete_package(): void
    {
        $basecamp = Basecamp::first();
        $package = Package::create([
            'basecamp_id' => $basecamp->id,
            'name' => 'Paket Test Delete ' . $this->unique,
            'type' => 'reguler',
            'price' => 50000,
            'min_participants' => 1,
            'max_participants' => 5,
            'description' => 'Akan dihapus',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($package) {
            $browser->loginAs($this->admin)
                    ->visit('/basecamp/packages')
                    ->waitForText('Daftar Paket Layanan')
                    ->press('Hapus')
                    ->waitForDialog()
                    ->acceptDialog()
                    ->waitForText('berhasil dihapus')
                    ->assertSee('berhasil dihapus');
        });
    }
}