<?php

namespace Tests\Browser;

use App\Domain\Auth\Models\User;
use App\Domain\Basecamp\Models\Facility;
use App\Domain\FAQ\Models\FAQ;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AdminFacilityFaqTest extends DuskTestCase
{
    protected User $admin;
    protected string $unique;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('email', 'superadmin@gedebooking.com')->firstOrFail();
        $this->unique = now()->format('YmdHis');
    }

    public function test_admin_can_create_facility(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/facilities/create')
                    ->waitForText('Tambah Fasilitas')
                    ->type('name', 'Fasilitas E2E ' . $this->unique)
                    ->type('icon', 'fa-solid fa-tent')
                    ->type('description', 'Fasilitas untuk E2E testing')
                    ->press('Simpan')
                    ->waitForText('Fasilitas berhasil ditambahkan')
                    ->assertSee('Fasilitas berhasil ditambahkan');
        });

        Facility::where('name', 'like', 'Fasilitas E2E ' . $this->unique)->delete();
    }

    public function test_admin_can_create_faq(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/faqs/create')
                    ->waitForText('Tambah FAQ')
                    ->type('question', 'Apa itu E2E test? ' . $this->unique)
                    ->type('answer', 'E2E test adalah pengujian end-to-end menggunakan Laravel Dusk.')
                    ->select('category', 'umum')
                    ->press('Simpan')
                    ->waitForText('FAQ berhasil ditambahkan')
                    ->assertSee('FAQ berhasil ditambahkan');
        });

        FAQ::where('question', 'like', 'Apa itu E2E test%')->delete();
    }

    public function test_admin_can_edit_faq(): void
    {
        $faq = FAQ::create([
            'question' => 'Test FAQ Edit ' . $this->unique,
            'answer' => 'Jawaban sebelum edit',
            'category' => 'umum',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($faq) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/faqs/' . $faq->id . '/edit')
                    ->waitForText('Edit FAQ')
                    ->type('question', 'Test FAQ Edited ' . $this->unique)
                    ->type('answer', 'Jawaban setelah edit - E2E')
                    ->press('Simpan')
                    ->waitForText('FAQ berhasil diperbarui')
                    ->assertSee('FAQ berhasil diperbarui');
        });

        $faq->delete();
    }
}