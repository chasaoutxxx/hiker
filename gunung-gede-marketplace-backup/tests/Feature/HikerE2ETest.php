<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\User;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Package\Models\Package;
use App\Domain\Quota\Models\Quota;
use App\Domain\Settings\Models\Setting;
use App\Domain\Trail\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HikerE2ETest extends TestCase
{
    use RefreshDatabase;

    protected Trail $trail;
    protected Basecamp $basecamp;
    protected Package $package;
    protected User $superAdmin;
    protected string $bookingUuid;
    protected string $checkInDate;

    public function setUp(): void
    {
        parent::setUp();

        Setting::create(['key' => 'mountain_status', 'value' => 'open']);
        Setting::create(['key' => 'otp_whatsapp_active', 'value' => '0']);
        Setting::create(['key' => 'prefix_ticket', 'value' => 'TKT-']);
        Setting::create(['key' => 'tax_percent', 'value' => '0']);
        Setting::create(['key' => 'ppn_active', 'value' => '0']);
        Setting::create(['key' => 'cashback_active', 'value' => '0']);

        $this->trail = Trail::factory()->create(['name' => 'Jalur Cibodas']);
        $this->basecamp = Basecamp::factory()->create([
            'trail_id' => $this->trail->id,
            'name' => 'Basecamp Cibodas',
            'is_active' => true,
        ]);
        $this->package = Package::factory()->create([
            'basecamp_id' => $this->basecamp->id,
            'name' => 'Paket Reguler',
            'type' => 'reguler',
            'price' => 50000,
            'original_price' => 50000,
            'is_active' => true,
            'min_participants' => 1,
        ]);

        $this->checkInDate = now()->addDays(3)->format('Y-m-d');

        Quota::create([
            'basecamp_id' => $this->basecamp->id,
            'date' => $this->checkInDate,
            'quota_limit' => 100,
            'quota_used' => 0,
        ]);

        $this->superAdmin = User::factory()->superAdmin()->create();
    }

    public function test_full_hiker_flow(): void
    {
        // 1. Register hiker
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Hiker Test',
            'email' => 'hiker@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '08123456789',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'user']]);

        $hiker = User::where('email', 'hiker@test.com')->first();
        $hiker->update(['ktp_path' => 'ktp/test-ktp.jpg']);
        Sanctum::actingAs($hiker);

        // 2. Browse trails (public)
        $response = $this->getJson('/api/v1/trails');
        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        // 3. Browse basecamps (public)
        $response = $this->getJson('/api/v1/basecamps');
        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        // 4. Create booking
        $checkInDate = $this->checkInDate;

        $response = $this->postJson('/api/v1/bookings', [
                'package_id' => $this->package->id,
                'basecamp_id' => $this->basecamp->id,
                'check_in_date' => $checkInDate,
                'notes' => 'Test booking E2E',
                'members' => [
                    [
                        'name' => 'Hiker Test',
                        'nik' => '1234567890123456',
                        'phone' => '08123456789',
                        'gender' => 'L',
                        'address' => 'Jl. Test No. 1',
                        'emergency_contact_name' => 'Emergency Contact',
                        'emergency_contact_phone' => '08987654321',
                        'emergency_contact_relation' => 'Keluarga',
                    ],
                ],
            ]);

        if ($response->status() !== 201) {
            dump($response->json());
        }
        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['uuid', 'booking_code']]);

        $this->bookingUuid = $response['data']['uuid'];
        $paymentUuid = $response['data']['payments'][0]['uuid'] ?? null;

        // 5. View booking
        Sanctum::actingAs($hiker);
        $response = $this->getJson("/api/v1/bookings/{$this->bookingUuid}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.uuid', $this->bookingUuid);

        // 6. Upload payment proof
        $file = UploadedFile::fake()->image('proof.jpg', 200, 200);
        Sanctum::actingAs($hiker);
        $response = $this->postJson("/api/v1/payments/{$paymentUuid}/upload-proof", [
                'proof_of_transfer' => $file,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        // 7. Simulate payment confirmation (as super_admin)
        Sanctum::actingAs($this->superAdmin);
        $response = $this->postJson("/api/v1/payments/{$paymentUuid}/simulate");

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        // 8. View e-ticket (re-fetch booking to get ticket UUID)
        Sanctum::actingAs($hiker);
        $response = $this->getJson("/api/v1/bookings/{$this->bookingUuid}");

        $response->assertStatus(200);
        $ticketUuid = $response['data']['tickets'][0]['uuid'] ?? null;
        $this->assertNotNull($ticketUuid);

        $response = $this->getJson("/api/v1/tickets/{$ticketUuid}");

        $response->assertStatus(200)
            ->assertJsonPath('data.exists', true);

        // 9. Get invoice
        Sanctum::actingAs($hiker);
        $response = $this->getJson("/api/v1/bookings/{$this->bookingUuid}/invoice");

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        // 10. Submit review (need booking_id integer, not uuid)
        Sanctum::actingAs($hiker);
        $response = $this->getJson("/api/v1/bookings/{$this->bookingUuid}");
        $bookingId = $response['data']['id'] ?? null;

        Sanctum::actingAs($hiker);
        $response = $this->postJson('/api/v1/reviews', [
                'booking_id' => $bookingId,
                'basecamp_id' => $this->basecamp->id,
                'rating' => 5,
                'comment' => 'Great experience!',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true);

        // 11. Toggle wishlist
        Sanctum::actingAs($hiker);
        $response = $this->postJson("/api/v1/wishlists/toggle/{$this->basecamp->id}");

        $this->assertContains($response->status(), [200, 201]);
        $this->assertTrue($response['data']['wishlisted']);

        // 12. Get notifications
        Sanctum::actingAs($hiker);
        $response = $this->getJson('/api/v1/notifications');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        // 13. Request reschedule
        $newDate = now()->addDays(10)->format('Y-m-d');
        Quota::create([
            'basecamp_id' => $this->basecamp->id,
            'date' => $newDate,
            'quota_limit' => 100,
            'quota_used' => 0,
        ]);
        Sanctum::actingAs($hiker);
        $response = $this->postJson("/api/v1/bookings/{$this->bookingUuid}/reschedule", [
            'new_date' => $newDate,
            'reason' => 'Change of plans',
        ]);

        if ($response->status() !== 200) {
            dump(['reschedule_error' => $response->json()]);
        }
        $response->assertStatus(200)
            ->assertJsonPath('success', true);
    }
}
