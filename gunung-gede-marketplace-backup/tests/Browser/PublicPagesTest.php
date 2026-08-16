<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PublicPagesTest extends DuskTestCase
{
    public function test_home_page_loads(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                    ->waitForText('Gede')
                    ->assertSee('Basecamp')
                    ->assertSee('Jalur Pendakian');
        });
    }

    public function test_basecamp_list_page_loads(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/basecamps')
                    ->waitForText('Basecamp')
                    ->assertSee('Filter');
        });
    }

    public function test_basecamp_detail_page_loads(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/basecamp/basecamp-cibodas-berkah')
                    ->waitForText('Basecamp')
                    ->assertSee('Pilihan Paket Layanan')
                    ->assertSee('Fasilitas');
        });
    }

    public function test_trails_page_loads(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/trails')
                    ->waitForText('Jalur Pendakian')
                    ->assertSee('Basecamp');
        });
    }

    public function test_articles_page_loads(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/articles')
                    ->waitForText('Artikel')
                    ->assertSee('Baca');
        });
    }

    public function test_faq_page_loads(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/faq')
                    ->waitForText('FAQ')
                    ->assertSee('Pertanyaan');
        });
    }

    public function test_register_page_loads(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/register')
                    ->waitForText('Daftar Akun Baru')
                    ->assertSee('Nama Lengkap');
        });
    }

    public function test_forgot_password_page_loads(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/forgot-password')
                    ->waitForText('Lupa Kata Sandi')
                    ->assertSee('Kirim Tautan Reset');
        });
    }

    public function test_error_404_page(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/nonexistent-page-xyz')
                    ->assertSee('404');
        });
    }
}