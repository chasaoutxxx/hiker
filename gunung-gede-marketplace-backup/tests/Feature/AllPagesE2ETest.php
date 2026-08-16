<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\User;
use App\Domain\Auth\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Comprehensive E2E Page Load Test
 *
 * Tests that EVERY GET page in the web app loads without errors (200/302).
 * Covers: Public pages, User dashboard, Basecamp dashboard, Admin dashboard.
 */
class AllPagesE2ETest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $pendaki;
    protected User $bcAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->admin = User::where('email', 'admin@gede.com')->first();
        $this->pendaki = User::where('email', 'pendaki@gede.com')->first();
        $this->bcAdmin = User::where('email', 'owner_cibodas@gede.com')->first();
    }

    // ──────────────────────────────────────────────────────────
    // 1. PUBLIC PAGES (no auth)
    // ──────────────────────────────────────────────────────────

    public function test_public_homepage(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_public_basecamps(): void
    {
        $this->get('/basecamps')->assertOk();
    }

    public function test_public_trails(): void
    {
        $this->get('/trails')->assertOk();
    }

    public function test_public_testimonials(): void
    {
        $this->get('/testimonials')->assertOk();
    }

    public function test_public_faq(): void
    {
        $this->get('/faq')->assertOk();
    }

    public function test_public_regulasi(): void
    {
        $this->get('/regulasi-pendakian')->assertOk();
    }

    public function test_public_about(): void
    {
        $this->get('/tentang-kami')->assertOk();
    }

    public function test_public_privacy(): void
    {
        $this->get('/kebijakan-privasi')->assertOk();
    }

    public function test_public_terms(): void
    {
        $this->get('/syarat-ketentuan')->assertOk();
    }

    public function test_public_login(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_public_register(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_public_forgot_password(): void
    {
        $this->get('/forgot-password')->assertOk();
    }

    public function test_public_sitemap(): void
    {
        $this->get('/sitemap.xml')->assertOk();
    }

    public function test_public_robots(): void
    {
        $this->get('/robots.txt')->assertOk();
    }

    public function test_public_basecamp_detail(): void
    {
        $bc = \App\Domain\Basecamp\Models\Basecamp::first();
        if ($bc) {
            $this->get('/basecamp/' . $bc->slug)->assertOk();
        } else {
            $this->markTestSkipped('No basecamp');
        }
    }

    public function test_public_trail_detail(): void
    {
        $trail = \App\Domain\Trail\Models\Trail::first();
        if ($trail) {
            $this->get('/trail/' . $trail->slug)->assertOk();
        } else {
            $this->markTestSkipped('No trail');
        }
    }

    // ──────────────────────────────────────────────────────────
    // 2. USER DASHBOARD (pendaki)
    // ──────────────────────────────────────────────────────────

    public function test_user_dashboard(): void
    {
        $this->actingAs($this->pendaki)->get('/dashboard')->assertOk();
    }

    public function test_user_profile(): void
    {
        $this->actingAs($this->pendaki)->get('/dashboard/profile')->assertOk();
    }

    public function test_user_notifications(): void
    {
        $this->actingAs($this->pendaki)->get('/dashboard/notifications')->assertOk();
    }

    public function test_user_wishlists(): void
    {
        $this->actingAs($this->pendaki)->get('/dashboard/wishlists')->assertOk();
    }

    public function test_user_referral(): void
    {
        $this->actingAs($this->pendaki)->get('/dashboard/referral')->assertOk();
    }

    public function test_user_notifications_unread_count(): void
    {
        $this->actingAs($this->pendaki)->get('/dashboard/notifications/unread-count')->assertOk();
    }

    // ──────────────────────────────────────────────────────────
    // 3. ADMIN DASHBOARD (super_admin)
    // ──────────────────────────────────────────────────────────

    public function test_admin_dashboard(): void
    {
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();
    }

    public function test_admin_bookings_all(): void
    {
        $this->actingAs($this->admin)->get('/admin/bookings')->assertOk();
    }

    public function test_admin_bookings_pending(): void
    {
        $this->actingAs($this->admin)->get('/admin/bookings/pending')->assertOk();
    }

    public function test_admin_reschedule_requests(): void
    {
        $this->actingAs($this->admin)->get('/admin/reschedule-requests')->assertOk();
    }

    public function test_admin_basecamps(): void
    {
        $this->actingAs($this->admin)->get('/admin/basecamps')->assertOk();
    }

    public function test_admin_basecamps_create(): void
    {
        $this->actingAs($this->admin)->get('/admin/basecamps/create')->assertOk();
    }

    public function test_admin_trails(): void
    {
        $this->actingAs($this->admin)->get('/admin/trails')->assertOk();
    }

    public function test_admin_trails_create(): void
    {
        $this->actingAs($this->admin)->get('/admin/trails/create')->assertOk();
    }

    public function test_admin_users(): void
    {
        $this->actingAs($this->admin)->get('/admin/users')->assertOk();
    }

    public function test_admin_users_create(): void
    {
        $this->actingAs($this->admin)->get('/admin/users/create')->assertOk();
    }

    public function test_admin_coupons(): void
    {
        $this->actingAs($this->admin)->get('/admin/coupons')->assertOk();
    }

    public function test_admin_coupons_create(): void
    {
        $this->actingAs($this->admin)->get('/admin/coupons/create')->assertOk();
    }

    public function test_admin_expenses(): void
    {
        $this->actingAs($this->admin)->get('/admin/expenses')->assertOk();
    }

    public function test_admin_expenses_create(): void
    {
        $this->actingAs($this->admin)->get('/admin/expenses/create')->assertOk();
    }

    public function test_admin_facilities(): void
    {
        $this->actingAs($this->admin)->get('/admin/facilities')->assertOk();
    }

    public function test_admin_facilities_create(): void
    {
        $this->actingAs($this->admin)->get('/admin/facilities/create')->assertOk();
    }

    public function test_admin_faqs(): void
    {
        $this->actingAs($this->admin)->get('/admin/faqs')->assertStatus(302);
    }

    public function test_admin_faqs_create(): void
    {
        $this->actingAs($this->admin)->get('/admin/faqs/create')->assertOk();
    }

    public function test_admin_reviews(): void
    {
        $this->actingAs($this->admin)->get('/admin/reviews')->assertOk();
    }

    public function test_admin_why_us(): void
    {
        $this->actingAs($this->admin)->get('/admin/why-us')->assertOk();
    }

    public function test_admin_why_us_create(): void
    {
        $this->actingAs($this->admin)->get('/admin/why-us/create')->assertOk();
    }

    public function test_admin_settings(): void
    {
        $this->actingAs($this->admin)->get('/admin/settings')->assertOk();
    }

    public function test_admin_info_center(): void
    {
        $this->actingAs($this->admin)->get('/admin/info-center')->assertOk();
    }

    public function test_admin_info_center_rejects_empty_terms(): void
    {
        $this->actingAs($this->admin)
            ->from('/admin/info-center?tab=terms')
            ->post('/admin/info-center/update', [
                'active_tab' => 'terms',
                'settings' => [
                    'terms_umum' => '',
                    'terms_dokumen' => 'Dokumen wajib.',
                    'terms_pembayaran' => 'Pembayaran wajib.',
                    'terms_etika' => 'Etika wajib.',
                ],
            ])
            ->assertSessionHasErrors('settings.terms_umum');
    }

    public function test_admin_info_center_rejects_empty_privacy(): void
    {
        $this->actingAs($this->admin)
            ->from('/admin/info-center?tab=privacy')
            ->post('/admin/info-center/update', [
                'active_tab' => 'privacy',
                'settings' => [
                    'privacy_pengumpulan' => 'Data yang dikumpulkan.',
                    'privacy_penggunaan' => '',
                    'privacy_perlindungan' => 'Perlindungan.',
                ],
            ])
            ->assertSessionHasErrors('settings.privacy_penggunaan');
    }

    public function test_admin_info_center_accepts_filled_terms(): void
    {
        $this->actingAs($this->admin)
            ->from('/admin/info-center?tab=terms')
            ->post('/admin/info-center/update', [
                'active_tab' => 'terms',
                'settings' => [
                    'terms_umum' => 'Ketentuan umum.',
                    'terms_dokumen' => 'Dokumen wajib.',
                    'terms_pembayaran' => 'Pembayaran wajib.',
                    'terms_etika' => 'Etika wajib.',
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    public function test_admin_maintenance(): void
    {
        $this->actingAs($this->admin)->get('/admin/maintenance')->assertOk();
    }

    public function test_admin_activity_logs(): void
    {
        $this->actingAs($this->admin)->get('/admin/activity-logs')->assertOk();
    }

    public function test_admin_visitor_stats(): void
    {
        $this->actingAs($this->admin)->get('/admin/visitor-stats')->assertOk();
    }

    public function test_admin_profile(): void
    {
        $this->actingAs($this->admin)->get('/admin/profile')->assertOk();
    }

    public function test_admin_cashback_withdrawals(): void
    {
        $this->actingAs($this->admin)->get('/admin/cashback-withdrawals')->assertOk();
    }

    public function test_admin_referral_settings(): void
    {
        $this->actingAs($this->admin)->get('/admin/referral-settings')->assertOk();
    }

    public function test_admin_daily_revenue(): void
    {
        $this->actingAs($this->admin)->get('/admin/reports/daily-revenue')->assertOk();
    }

    // ──────────────────────────────────────────────────────────
    // 4. BASECAMP DASHBOARD (admin_basecamp)
    // ──────────────────────────────────────────────────────────

    public function test_basecamp_dashboard(): void
    {
        $this->actingAs($this->bcAdmin)->get('/basecamp/dashboard')->assertOk();
    }

    public function test_basecamp_bookings(): void
    {
        $this->actingAs($this->bcAdmin)->get('/basecamp/bookings')->assertOk();
    }

    public function test_basecamp_packages(): void
    {
        $this->actingAs($this->bcAdmin)->get('/basecamp/packages')->assertOk();
    }

    public function test_basecamp_packages_create(): void
    {
        $this->actingAs($this->bcAdmin)->get('/basecamp/packages/create')->assertOk();
    }

    public function test_basecamp_quota(): void
    {
        $this->actingAs($this->bcAdmin)->get('/basecamp/quota')->assertOk();
    }

    public function test_basecamp_reviews(): void
    {
        $this->actingAs($this->bcAdmin)->get('/basecamp/reviews')->assertOk();
    }

    public function test_basecamp_reschedule_requests(): void
    {
        $this->actingAs($this->bcAdmin)->get('/basecamp/reschedule-requests')->assertOk();
    }

    public function test_basecamp_rental_items(): void
    {
        $this->actingAs($this->bcAdmin)->get('/basecamp/rental-items')->assertOk();
    }

    public function test_basecamp_rental_items_create(): void
    {
        $this->actingAs($this->bcAdmin)->get('/basecamp/rental-items/create')->assertOk();
    }

    public function test_basecamp_settings(): void
    {
        $this->actingAs($this->bcAdmin)->get('/basecamp/settings')->assertOk();
    }

    public function test_basecamp_kontak(): void
    {
        $this->actingAs($this->bcAdmin)->get('/basecamp/kontak')->assertOk();
    }

    public function test_basecamp_notifications(): void
    {
        $this->actingAs($this->bcAdmin)->get('/basecamp/notifications')->assertOk();
    }

    // ──────────────────────────────────────────────────────────
    // 5. AUTH GUARDS
    // ──────────────────────────────────────────────────────────

    public function test_dashboard_redirects_guest(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_redirects_guest(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_basecamp_redirects_guest(): void
    {
        $this->get('/basecamp/dashboard')->assertRedirect('/login');
    }

    // ──────────────────────────────────────────────────────────
    // 6. ROLE GUARDS
    // ──────────────────────────────────────────────────────────

    public function test_pendaki_cannot_access_admin(): void
    {
        $r = $this->actingAs($this->pendaki)->get('/admin/dashboard');
        $this->assertTrue(in_array($r->getStatusCode(), [302, 403]));
    }

    public function test_pendaki_cannot_access_basecamp_dashboard(): void
    {
        $r = $this->actingAs($this->pendaki)->get('/basecamp/dashboard');
        $this->assertTrue(in_array($r->getStatusCode(), [302, 403]));
    }
}
