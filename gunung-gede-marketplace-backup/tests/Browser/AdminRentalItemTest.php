<?php

namespace Tests\Browser;

use App\Domain\Auth\Models\User;
use App\Domain\Basecamp\Models\RentalItem;
use App\Domain\Basecamp\Models\Basecamp;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AdminRentalItemTest extends DuskTestCase
{
    protected User $admin;
    protected string $unique;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('email', 'superadmin@gedebooking.com')->firstOrFail();
        $this->unique = now()->format('YmdHis');
    }

    public function test_admin_can_create_rental_item(): void
    {
        $basecamp = Basecamp::first();

        $this->browse(function (Browser $browser) use ($basecamp) {
            $browser->loginAs($this->admin)
                    ->visit('/basecamp/rental-items/create')
                    ->waitForText('Tambah Alat Sewa')
                    ->type('name', 'Tenda E2E Test ' . $this->unique)
                    ->select('category', 'tenda')
                    ->type('price_per_day', '50000')
                    ->type('stock', '10')
                    ->type('description', 'Tenda untuk E2E testing')
                    ->press('Simpan')
                    ->waitForText('berhasil ditambahkan')
                    ->assertSee('berhasil ditambahkan');
        });

        RentalItem::where('name', 'like', 'Tenda E2E Test ' . $this->unique)->delete();
    }

    public function test_admin_can_edit_rental_item(): void
    {
        $basecamp = Basecamp::first();
        $item = RentalItem::create([
            'basecamp_id' => $basecamp->id,
            'name' => 'Sleeping Bag E2E ' . $this->unique,
            'price_per_day' => 25000,
            'stock' => 20,
            'description' => 'Before edit',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($item) {
            $browser->loginAs($this->admin)
                    ->visit('/basecamp/rental-items/' . $item->id . '/edit')
                    ->waitForText('Edit Alat Sewa')
                    ->type('price_per_day', '30000')
                    ->type('description', 'After edit - E2E test')
                    ->press('Simpan')
                    ->waitForText('berhasil diperbarui')
                    ->assertSee('berhasil diperbarui');
        });

        $item->delete();
    }

    public function test_admin_can_delete_rental_item(): void
    {
        $basecamp = Basecamp::first();
        $item = RentalItem::create([
            'basecamp_id' => $basecamp->id,
            'name' => 'Carrier E2E Delete ' . $this->unique,
            'price_per_day' => 75000,
            'stock' => 5,
            'description' => 'Akan dihapus',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($item) {
            $browser->loginAs($this->admin)
                    ->visit('/basecamp/rental-items')
                    ->waitForText('Daftar Alat Sewa')
                    ->press('Hapus')
                    ->waitForDialog()
                    ->acceptDialog()
                    ->waitForText('berhasil dihapus')
                    ->assertSee('berhasil dihapus');
        });
    }
}