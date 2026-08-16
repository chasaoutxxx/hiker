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

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function setUp(): void
    {
        parent::setUp();
        Setting::create(['key' => 'mountain_status', 'value' => 'open']);
        Setting::create(['key' => 'tax_percent', 'value' => '1']);
        Setting::create(['key' => 'ppn_active', 'value' => '0']);
        Setting::create(['key' => 'payment_expiration_hours', 'value' => '24']);
        Setting::create(['key' => 'ppn_percent', 'value' => '11']);
    }

    public function test_user_can_view_checkout_page()
    {
        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $package = Package::factory()->create(['basecamp_id' => $basecamp->id]);

        $user = User::factory()->pendaki()->create();

        $response = $this->actingAs($user)->get('/booking/checkout/' . $package->slug);

        $response->assertStatus(200);
    }

    public function test_user_can_create_booking()
    {
        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $package = Package::factory()->create([
            'basecamp_id' => $basecamp->id,
            'price' => 150000,
            'discount_price' => null,
        ]);
        Quota::factory()->create([
            'basecamp_id' => $basecamp->id,
            'date' => now()->addDays(7)->format('Y-m-d'),
            'quota_limit' => 50,
            'quota_used' => 0,
        ]);

        $user = User::factory()->pendaki()->create();

        $response = $this->actingAs($user)->post('/booking/checkout', [
            'package_id' => $package->id,
            'check_in_date' => now()->addDays(7)->format('Y-m-d'),
            'group_size' => 2,
            'notes' => 'Test booking',
            'members' => [
                [
                    'name' => 'Leader Name',
                    'nik' => '1234567890123456',
                    'phone' => '081234567890',
                    'gender' => 'male',
                    'is_leader' => true,
                    'address' => 'Test Address',
                    'emergency_contact_name' => 'Emergency Contact',
                    'emergency_contact_phone' => '081234567899',
                    'emergency_contact_relation' => 'family',
                    'ktp' => \Illuminate\Http\UploadedFile::fake()->image('ktp.jpg'),
                ],
                [
                    'name' => 'Member Name',
                    'nik' => '1234567890123457',
                    'phone' => '081234567891',
                    'gender' => 'female',
                    'is_leader' => false,
                ],
            ],
            'agree_terms' => 'on',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'user_id' => $user->id,
            'basecamp_id' => $basecamp->id,
            'package_id' => $package->id,
            'subtotal' => 300000,
        ]);
    }

    public function test_booking_requires_authentication()
    {
        $response = $this->get('/booking/checkout/test-package');
        $response->assertRedirect('/login');
    }

    public function test_mountain_closed_blocks_booking()
    {
        Setting::where('key', 'mountain_status')->update(['value' => 'closed']);

        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $package = Package::factory()->create(['basecamp_id' => $basecamp->id]);

        $user = User::factory()->pendaki()->create();

        $response = $this->actingAs($user)->get('/booking/checkout/' . $package->slug);

        $response->assertRedirect('/');
        $response->assertSessionHas('error');
    }

    public function test_booking_decrements_quota()
    {
        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $package = Package::factory()->create([
            'basecamp_id' => $basecamp->id,
            'price' => 150000,
        ]);
        $quota = Quota::factory()->create([
            'basecamp_id' => $basecamp->id,
            'date' => now()->addDays(7)->format('Y-m-d'),
            'quota_limit' => 50,
            'quota_used' => 5,
        ]);

        $user = User::factory()->pendaki()->create();

        $this->actingAs($user)->post('/booking/checkout', [
            'package_id' => $package->id,
            'check_in_date' => now()->addDays(7)->format('Y-m-d'),
            'group_size' => 3,
            'notes' => '',
            'members' => [
                [
                    'name' => 'Leader',
                    'nik' => '1111111111111111',
                    'phone' => '081111111111',
                    'gender' => 'male',
                    'is_leader' => true,
                    'address' => 'Addr',
                    'emergency_contact_name' => 'EC',
                    'emergency_contact_phone' => '082222',
                    'emergency_contact_relation' => 'family',
                    'ktp' => \Illuminate\Http\UploadedFile::fake()->image('ktp.jpg'),
                ],
                ['name' => 'Member1', 'nik' => '1111111111111112', 'phone' => '081111111112', 'gender' => 'female', 'is_leader' => false],
                ['name' => 'Member2', 'nik' => '1111111111111113', 'phone' => '081111111113', 'gender' => 'male', 'is_leader' => false],
            ],
            'agree_terms' => 'on',
        ]);

        $this->assertDatabaseHas('quotas', [
            'id' => $quota->id,
            'quota_used' => 8,
        ]);
    }

    public function test_web_booking_fails_when_quota_is_full()
    {
        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $package = Package::factory()->create([
            'basecamp_id' => $basecamp->id,
            'price' => 150000,
        ]);
        $quota = Quota::factory()->create([
            'basecamp_id' => $basecamp->id,
            'date' => now()->addDays(7)->format('Y-m-d'),
            'quota_limit' => 10,
            'quota_used' => 10, // FULL QUOTA
        ]);

        $user = User::factory()->pendaki()->create();

        $response = $this->actingAs($user)->post('/booking/checkout', [
            'package_id' => $package->id,
            'check_in_date' => now()->addDays(7)->format('Y-m-d'),
            'group_size' => 2,
            'notes' => '',
            'members' => [
                [
                    'name' => 'Leader',
                    'nik' => '1111111111111111',
                    'phone' => '081111111111',
                    'gender' => 'male',
                    'is_leader' => true,
                    'address' => 'Addr',
                    'emergency_contact_name' => 'EC',
                    'emergency_contact_phone' => '082222',
                    'emergency_contact_relation' => 'family',
                    'ktp' => \Illuminate\Http\UploadedFile::fake()->image('ktp.jpg'),
                ],
                ['name' => 'Member1', 'nik' => '1111111111111112', 'phone' => '081111111112', 'gender' => 'female', 'is_leader' => false],
            ],
            'agree_terms' => 'on',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['checkout_error']);
        $this->assertDatabaseMissing('bookings', [
            'user_id' => $user->id,
            'basecamp_id' => $basecamp->id,
        ]);
        // Quota should remain 10 used out of 10
        $this->assertDatabaseHas('quotas', [
            'id' => $quota->id,
            'quota_used' => 10,
        ]);
    }

    public function test_web_booking_switch_alternative_basecamp_uses_correct_type_column()
    {
        // Two basecamps on the same trail, same package type (reguler).
        // Submitting package_id from basecamp A but basecamp_id of basecamp B
        // triggers the alternate-package resolution branch (BookingController:234-242)
        // which previously used the non-existent `package_type` column → QueryException.
        $trail = Trail::factory()->create();
        $basecampA = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $basecampB = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $packageA = Package::factory()->create([
            'basecamp_id' => $basecampA->id,
            'name' => 'Paket Reguler A',
            'slug' => 'paket-reguler-a-' . \Illuminate\Support\Str::random(4),
            'type' => 'reguler',
            'price' => 150000,
            'original_price' => 150000,
        ]);
        $packageB = Package::factory()->create([
            'basecamp_id' => $basecampB->id,
            'name' => 'Paket Reguler B',
            'slug' => 'paket-reguler-b-' . \Illuminate\Support\Str::random(4),
            'type' => 'reguler',
            'price' => 175000,
            'original_price' => 175000,
        ]);

        Quota::factory()->create([
            'basecamp_id' => $basecampB->id,
            'date' => now()->addDays(7)->format('Y-m-d'),
            'quota_limit' => 50,
            'quota_used' => 0,
        ]);

        $user = User::factory()->pendaki()->create();

        $response = $this->actingAs($user)->post('/booking/checkout', [
            'package_id' => $packageA->id,
            'basecamp_id' => $basecampB->id,
            'check_in_date' => now()->addDays(7)->format('Y-m-d'),
            'group_size' => 1,
            'notes' => '',
            'members' => [
                [
                    'name' => 'Leader',
                    'nik' => '1111111111111111',
                    'phone' => '081111111111',
                    'gender' => 'male',
                    'is_leader' => true,
                    'address' => 'Addr',
                    'emergency_contact_name' => 'EC',
                    'emergency_contact_phone' => '082222',
                    'emergency_contact_relation' => 'family',
                    'ktp' => \Illuminate\Http\UploadedFile::fake()->image('ktp.jpg'),
                ],
            ],
            'agree_terms' => 'on',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $booking = \App\Domain\Booking\Models\Booking::where('user_id', $user->id)->latest()->first();
        $this->assertNotNull($booking);
        $this->assertSame($basecampB->id, $booking->basecamp_id);
        // Package resolved to basecamp B's same-type package (not packageA)
        $this->assertSame($packageB->id, $booking->package_id);
    }

    public function test_manual_confirm_revenue_includes_rentals()
    {
        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $package = Package::factory()->create([
            'basecamp_id' => $basecamp->id,
            'name' => 'Paket Revenue',
            'slug' => 'paket-revenue-' . \Illuminate\Support\Str::random(4),
            'type' => 'reguler',
            'price' => 150000,
            'original_price' => 150000,
            'duration_days' => 1,
        ]);
        $rental = \App\Domain\Basecamp\Models\RentalItem::create([
            'basecamp_id' => $basecamp->id,
            'name' => 'Tenda 2P',
            'price_per_day' => 10000,
            'stock' => 5,
            'is_active' => true,
        ]);

        Quota::factory()->create([
            'basecamp_id' => $basecamp->id,
            'date' => now()->addDays(7)->format('Y-m-d'),
            'quota_limit' => 50,
            'quota_used' => 0,
        ]);

        $user = User::factory()->pendaki()->create();
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($user)->post('/booking/checkout', [
            'package_id' => $package->id,
            'check_in_date' => now()->addDays(7)->format('Y-m-d'),
            'group_size' => 1,
            'notes' => '',
            'rentals' => [
                ['rental_item_id' => $rental->id, 'quantity' => 2],
            ],
            'duration_days' => 1,
            'members' => [
                [
                    'name' => 'Leader',
                    'nik' => '1111111111111111',
                    'phone' => '081111111111',
                    'gender' => 'male',
                    'is_leader' => true,
                    'address' => 'Addr',
                    'emergency_contact_name' => 'EC',
                    'emergency_contact_phone' => '082222',
                    'emergency_contact_relation' => 'family',
                    'ktp' => \Illuminate\Http\UploadedFile::fake()->image('ktp.jpg'),
                ],
            ],
            'agree_terms' => 'on',
        ]);

        $booking = \App\Domain\Booking\Models\Booking::where('user_id', $user->id)->latest()->first();
        $this->assertNotNull($booking);
        $this->assertSame('pending', $booking->status);

        // Revenue recorded on confirm must include rental subtotal:
        // package 150000 x 1 member + rental 10000 x 2 x 1 = 170000
        $this->actingAs($admin)->post("/basecamp/booking/{$booking->uuid}/confirm");
        $booking->refresh();

        $this->assertSame('lunas', $booking->status);
        $this->assertDatabaseHas('basecamp_revenues', [
            'booking_id' => $booking->id,
            'amount' => 170000,
        ]);
    }
}
