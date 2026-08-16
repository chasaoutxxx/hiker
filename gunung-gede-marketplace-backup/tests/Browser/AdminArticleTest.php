<?php

namespace Tests\Browser;

use App\Domain\Auth\Models\User;
use App\Domain\Article\Models\Article;
use App\Domain\Article\Models\ArticleCategory;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AdminArticleTest extends DuskTestCase
{
    protected User $admin;
    protected string $unique;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::where('email', 'superadmin@gedebooking.com')->firstOrFail();
        $this->unique = now()->format('YmdHis');
    }

    public function test_admin_can_create_article(): void
    {
        $category = ArticleCategory::first();

        $this->browse(function (Browser $browser) use ($category) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/articles/create')
                    ->waitForText('Tambah Artikel Baru')
                    ->type('title', 'Test Artikel E2E ' . $this->unique)
                    ->type('content', 'Konten artikel untuk testing E2E. Lorem ipsum dolor sit amet.')
                    ->select('category_id', $category?->id ?? '1')
                    ->select('status', 'published')
                    ->press('Simpan')
                    ->waitForText('Artikel berhasil ditambahkan')
                    ->assertSee('Artikel berhasil ditambahkan');
        });

        Article::where('title', 'like', 'Test Artikel E2E ' . $this->unique)->delete();
    }

    public function test_admin_can_edit_article(): void
    {
        $article = Article::create([
            'title' => 'Test Edit Artikel ' . $this->unique,
            'slug' => 'test-edit-artikel-' . $this->unique,
            'content' => 'Konten sebelum edit',
            'status' => 'draft',
            'user_id' => $this->admin->id,
        ]);

        $this->browse(function (Browser $browser) use ($article) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/articles/' . $article->id . '/edit')
                    ->waitForText('Edit Artikel')
                    ->type('title', 'Test Edited Artikel ' . $this->unique)
                    ->type('content', 'Konten setelah edit - E2E test')
                    ->select('status', 'published')
                    ->press('Simpan')
                    ->waitForText('Artikel berhasil diperbarui')
                    ->assertSee('Artikel berhasil diperbarui');
        });

        $article->delete();
    }

    public function test_admin_can_delete_article(): void
    {
        $article = Article::create([
            'title' => 'Test Delete Artikel ' . $this->unique,
            'slug' => 'test-delete-artikel-' . $this->unique,
            'content' => 'Akan dihapus',
            'status' => 'draft',
            'user_id' => $this->admin->id,
        ]);

        $this->browse(function (Browser $browser) use ($article) {
            $browser->loginAs($this->admin)
                    ->visit('/admin/articles')
                    ->waitForText('Daftar Artikel')
                    ->press('Hapus')
                    ->waitForDialog()
                    ->acceptDialog()
                    ->waitForText('berhasil dihapus')
                    ->assertSee('berhasil dihapus');
        });
    }
}