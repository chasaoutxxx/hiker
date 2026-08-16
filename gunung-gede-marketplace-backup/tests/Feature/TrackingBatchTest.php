<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\User;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Booking\Models\Booking;
use App\Domain\Package\Models\Package;
use App\Domain\Settings\Models\Setting;
use App\Domain\Trail\Models\Trail;
use App\Domain\Tracking\Models\UserTracking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingBatchTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::create(['key' => 'mountain_status', 'value' => 'open']);
        
        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $package = Package::factory()->create(['basecamp_id' => $basecamp->id]);

        $this->user = User::factory()->pendaki()->create();

        $this->booking = Booking::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'booking_code' => 'BK-TEST',
            'user_id' => $this->user->id,
            'basecamp_id' => $basecamp->id,
            'package_id' => $package->id,
            'check_in_date' => now()->addDays(2),
            'group_size' => 1,
            'subtotal' => 150000,
            'total_amount' => 150000,
            'status' => 'checked_in', // active status
        ]);
    }

    public function test_user_can_send_batch_coordinates(): void
    {
        $response = $this->actingAs($this->user)->postJson('/api/v1/tracking/batch', [
            'booking_uuid' => $this->booking->uuid,
            'points' => [
                [
                    'latitude' => -6.789,
                    'longitude' => 106.987,
                    'altitude' => 1500,
                    'speed' => 1.2,
                    'captured_at' => '2026-07-23T07:00:00.000Z'
                ],
                [
                    'latitude' => -6.790,
                    'longitude' => 106.988,
                    'altitude' => 1550,
                    'speed' => 0.8,
                    'captured_at' => '2026-07-23 07:05:00'
                ],
            ]
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('message', '2 titik lokasi berhasil disinkronisasi.');

        $this->assertDatabaseHas('user_tracking', [
            'booking_id' => $this->booking->id,
            'latitude' => -6.789,
            'longitude' => 106.987,
            'altitude' => 1500,
        ]);

        $this->assertDatabaseHas('user_tracking', [
            'booking_id' => $this->booking->id,
            'latitude' => -6.790,
            'longitude' => 106.988,
            'altitude' => 1550,
        ]);
    }

    public function test_batch_validation_fails_on_missing_fields(): void
    {
        $response = $this->actingAs($this->user)->postJson('/api/v1/tracking/batch', [
            'booking_uuid' => $this->booking->uuid,
            'points' => [
                [
                    'latitude' => -6.789,
                    // missing longitude
                    'captured_at' => '2026-07-23 07:00:00'
                ]
            ]
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['points.0.longitude']);
    }

    public function test_non_owner_cannot_send_batch_coordinates(): void
    {
        $otherUser = User::factory()->pendaki()->create();

        $response = $this->actingAs($otherUser)->postJson('/api/v1/tracking/batch', [
            'booking_uuid' => $this->booking->uuid,
            'points' => [
                [
                    'latitude' => -6.789,
                    'longitude' => 106.987,
                    'captured_at' => '2026-07-23 07:00:00'
                ]
            ]
        ]);

        $response->assertStatus(404);
    }

    public function test_tracking_rejected_when_disabled_by_admin(): void
    {
        Setting::updateOrCreate(['key' => 'live_tracking_enabled'], ['value' => '0']);

        $response = $this->actingAs($this->user)->postJson('/api/v1/tracking/batch', [
            'booking_uuid' => $this->booking->uuid,
            'points' => [
                [
                    'latitude' => -6.789,
                    'longitude' => 106.987,
                    'captured_at' => '2026-07-23 07:00:00'
                ]
            ]
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseCount('user_tracking', 0);
    }

    public function test_settings_exposes_live_tracking_enabled(): void
    {
        Setting::updateOrCreate(['key' => 'live_tracking_enabled'], ['value' => '0']);

        $response = $this->getJson('/api/v1/settings');

        $response->assertStatus(200);
        $response->assertJsonPath('data.live_tracking_enabled', false);
    }

    public function test_settings_exposes_announcement_popup(): void
    {
        Setting::updateOrCreate(['key' => 'popup_active'], ['value' => '1']);
        Setting::updateOrCreate(['key' => 'popup_image'], ['value' => 'settings/popup/announcement.png']);

        $response = $this->getJson('/api/v1/settings');

        $response->assertStatus(200);
        $response->assertJsonPath('data.popup_active', true);
        $response->assertJsonPath('data.popup_image', asset('storage/settings/popup/announcement.png'));
    }

    public function test_settings_hides_announcement_popup_when_inactive(): void
    {
        Setting::updateOrCreate(['key' => 'popup_active'], ['value' => '0']);
        Setting::updateOrCreate(['key' => 'popup_image'], ['value' => 'settings/popup/announcement.png']);

        $response = $this->getJson('/api/v1/settings');

        $response->assertStatus(200);
        $response->assertJsonPath('data.popup_active', false);
        $response->assertJsonPath('data.popup_image', null);
    }

    public function test_tracking_works_when_enabled_by_default(): void
    {
        Setting::updateOrCreate(['key' => 'live_tracking_enabled'], ['value' => '1']);

        $response = $this->actingAs($this->user)->postJson('/api/v1/tracking/batch', [
            'booking_uuid' => $this->booking->uuid,
            'points' => [
                [
                    'latitude' => -6.789,
                    'longitude' => 106.987,
                    'captured_at' => '2026-07-23 07:00:00'
                ]
            ]
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('user_tracking', ['booking_id' => $this->booking->id]);
    }
}
