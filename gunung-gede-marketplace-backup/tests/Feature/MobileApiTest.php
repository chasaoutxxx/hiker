<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\User;
use App\Domain\Basecamp\Models\Basecamp;

use App\Domain\Package\Models\Package;
use App\Domain\Quota\Models\Quota;
use App\Domain\Settings\Models\Setting;
use App\Domain\Trail\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    protected $trail;
    protected $basecamp;
    protected $adminUser;
    protected $regularUser;

    public function setUp(): void
    {
        parent::setUp();
        Setting::create(['key' => 'mountain_status', 'value' => 'open']);
        
        $this->trail = Trail::factory()->create();
        $this->basecamp = Basecamp::factory()->create(['trail_id' => $this->trail->id]);
        
        $this->adminUser = User::factory()->adminBasecamp()->create([
            'basecamp_id' => $this->basecamp->id,
        ]);
        $this->regularUser = User::factory()->pendaki()->create();
    }

    public function test_non_admin_cannot_access_basecamp_dashboard_api()
    {
        // Guest user blocked
        $response = $this->getJson('/api/v1/basecamp/dashboard');
        $response->assertStatus(401);

        // Hiker user blocked with 403 (Unauthorized)
        $response = $this->actingAs($this->regularUser)->getJson('/api/v1/basecamp/dashboard');
        $response->assertStatus(403);
    }

    public function test_admin_basecamp_can_access_basecamp_dashboard_api()
    {
        Package::factory()->create([
            'basecamp_id' => $this->basecamp->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->getJson('/api/v1/basecamp/dashboard');
        
        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('basecamp.name', $this->basecamp->name)
            ->assertJsonStructure([
                'success',
                'basecamp' => ['id', 'name', 'code'],
                'stats' => ['active_packages', 'bookings_today', 'bookings_this_month', 'monthly_revenue', 'quota'],
                'recent_bookings',
            ]);
    }

    public function test_admin_basecamp_can_update_quota_api()
    {
        $targetDate = now()->addDays(2)->format('Y-m-d');

        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/v1/basecamp/quota/update', [
                'date' => $targetDate,
                'quota_limit' => 150,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('quota.quota_limit', 150);

        $quota = Quota::where('basecamp_id', $this->basecamp->id)
            ->where('date', \Carbon\Carbon::parse($targetDate)->startOfDay())
            ->first();

        $this->assertNotNull($quota);
        $this->assertEquals(150, $quota->quota_limit);
    }

    public function test_admin_basecamp_can_toggle_package_active_api()
    {
        $package = Package::factory()->create([
            'basecamp_id' => $this->basecamp->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->postJson("/api/v1/basecamp/packages/{$package->id}/toggle-active");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('package.is_active', false);

        $package->refresh();
        $this->assertFalse((bool)$package->is_active);
    }

    public function test_admin_basecamp_can_create_package_api()
    {
        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/v1/basecamp/packages/store', [
                'name' => 'Paket Baru API',
                'type' => 'lengkap',
                'description' => 'Paket lengkap via Android API.',
                'original_price' => 50000,
                'min_participants' => 2,
                'max_participants' => 10,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('package.name', 'Paket Baru API')
            ->assertJsonPath('package.original_price', 50000);

        $package = Package::where('name', 'Paket Baru API')->first();
        $this->assertNotNull($package);
        $this->assertEquals(50000, $package->original_price);
        $this->assertEquals(50000, $package->price); // Defaults to original_price for partner
    }

    public function test_admin_basecamp_can_update_profile_api()
    {
        $response = $this->actingAs($this->adminUser)
            ->postJson('/api/v1/basecamp/profile/update', [
                'description' => 'Deskripsi baru basecamp.',
                'address' => 'Alamat baru cibodas.',
                'phone' => '08987654321',
                'whatsapp' => '08987654321',
                'email' => 'newcibodas@gede.com',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('basecamp.description', 'Deskripsi baru basecamp.')
            ->assertJsonPath('basecamp.address', 'Alamat baru cibodas.');

        $this->basecamp->refresh();
        $this->assertEquals('Deskripsi baru basecamp.', $this->basecamp->description);
        $this->assertEquals('Alamat baru cibodas.', $this->basecamp->address);
    }

    public function test_admin_basecamp_can_update_package_api()
    {
        $package = Package::factory()->create([
            'basecamp_id' => $this->basecamp->id,
            'name' => 'Old Package Name',
            'type' => 'reguler',
            'original_price' => 45000,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->postJson("/api/v1/basecamp/packages/{$package->id}/update", [
                'name' => 'Updated Package Name',
                'type' => 'lengkap',
                'original_price' => 55000,
                'min_participants' => 3,
                'max_participants' => 15,
                'description' => 'Updated description.',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('package.name', 'Updated Package Name')
            ->assertJsonPath('package.original_price', 55000);

        $package->refresh();
        $this->assertEquals('Updated Package Name', $package->name);
        $this->assertEquals(55000, $package->original_price);
    }
}
