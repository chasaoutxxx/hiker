<?php

namespace Tests\Feature;

use App\Domain\Auth\Models\User;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Booking\Models\Booking;
use App\Domain\Notification\Models\Notification;
use App\Domain\Package\Models\Package;
use App\Domain\Quota\Models\Quota;
use App\Domain\Settings\Models\Setting;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Trail\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use App\Events\NotificationBroadcast;
use Tests\TestCase;

class FullNotificationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $pendaki;
    protected User $superAdmin;
    protected Basecamp $basecamp;
    protected Package $package;
    protected \Carbon\Carbon $checkInDate;

    public function setUp(): void
    {
        parent::setUp();

        Setting::create(['key' => 'mountain_status', 'value' => 'open']);
        Setting::create(['key' => 'tax_percent', 'value' => '1']);
        Setting::create(['key' => 'ppn_active', 'value' => '0']);
        Setting::create(['key' => 'payment_expiration_hours', 'value' => '24']);
        Setting::create(['key' => 'ppn_percent', 'value' => '11']);

        $trail = Trail::factory()->create(['name' => 'Jalur Cibodas']);
        $this->basecamp = Basecamp::factory()->create([
            'trail_id' => $trail->id,
            'name' => 'Basecamp Cibodas',
        ]);
        $this->package = Package::factory()->create([
            'basecamp_id' => $this->basecamp->id,
            'price' => 150000,
            'discount_price' => null,
            'min_participants' => 1,
            'max_participants' => 10,
        ]);

        Quota::factory()->create([
            'basecamp_id' => $this->basecamp->id,
            'date' => now()->addDays(7)->format('Y-m-d'),
            'quota_limit' => 50,
            'quota_used' => 0,
        ]);

        $this->pendaki = User::factory()->pendaki()->create([
            'notif_in_app' => true,
            'notif_email' => false,
            'notif_whatsapp' => false,
        ]);

        $this->superAdmin = User::factory()->superAdmin()->create([
            'notif_in_app' => true,
        ]);

        $this->checkInDate = now()->addDays(7);
    }

    public function test_booking_creates_notification_for_user(): void
    {
        $response = $this->actingAs($this->pendaki)->post('/booking/checkout', [
            'package_id' => $this->package->id,
            'check_in_date' => $this->checkInDate->format('Y-m-d'),

            'group_size' => 2,
            'notes' => 'Test flow',
            'members' => [
                [
                    'name' => 'Leader',
                    'nik' => '1234567890123456',
                    'phone' => '081234567890',
                    'gender' => 'male',
                    'is_leader' => true,
                    'address' => 'Test',
                    'emergency_contact_name' => 'EC',
                    'emergency_contact_phone' => '081234567899',
                    'emergency_contact_relation' => 'family',
                    'ktp' => \Illuminate\Http\UploadedFile::fake()->image('ktp.jpg'),
                ],
                [
                    'name' => 'Member',
                    'nik' => '1234567890123457',
                    'phone' => '081234567891',
                    'gender' => 'female',
                    'is_leader' => false,
                ],
            ],
            'agree_terms' => 'on',
        ]);

        $booking = Booking::where('user_id', $this->pendaki->id)->first();
        $this->assertNotNull($booking);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->pendaki->id,
            'title' => 'Booking Berhasil',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
    }

    public function test_booking_creates_notification_for_admin(): void
    {
        $this->actingAs($this->pendaki)->post('/booking/checkout', [
            'package_id' => $this->package->id,
            'check_in_date' => $this->checkInDate->format('Y-m-d'),

            'group_size' => 1,
            'members' => [
                [
                    'name' => 'Solo Hiker',
                    'nik' => '1234567890123456',
                    'phone' => '081234567890',
                    'gender' => 'male',
                    'is_leader' => true,
                    'address' => 'Test',
                    'emergency_contact_name' => 'EC',
                    'emergency_contact_phone' => '081234567899',
                    'emergency_contact_relation' => 'family',
                    'ktp' => \Illuminate\Http\UploadedFile::fake()->image('ktp.jpg'),
                ],
            ],
            'agree_terms' => 'on',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->superAdmin->id,
            'title' => 'Booking Baru',
        ]);
    }

    public function test_notification_contains_booking_code(): void
    {
        $this->actingAs($this->pendaki)->post('/booking/checkout', [
            'package_id' => $this->package->id,
            'check_in_date' => $this->checkInDate->format('Y-m-d'),
            'group_size' => 1,
            'members' => [
                [
                    'name' => 'Solo Hiker',
                    'nik' => '1234567890123456',
                    'phone' => '081234567890',
                    'gender' => 'male',
                    'is_leader' => true,
                    'address' => 'Test',
                    'emergency_contact_name' => 'EC',
                    'emergency_contact_phone' => '081234567899',
                    'emergency_contact_relation' => 'family',
                    'ktp' => \Illuminate\Http\UploadedFile::fake()->image('ktp.jpg'),
                ],
            ],
            'agree_terms' => 'on',
        ]);

        $booking = Booking::where('user_id', $this->pendaki->id)->first();

        $notif = Notification::where('user_id', $this->pendaki->id)->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString($booking->booking_code, $notif->message);
    }

    public function test_payment_upload_notifies_admin(): void
    {
        $booking = $this->createPendingBooking();
        $this->actingAs($this->pendaki);

        $this->post("/payment/upload-proof/{$booking->uuid}", [
            'payment_method' => 'bca',
            'proof_of_transfer' => \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg', 200, 200),
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->superAdmin->id,
            'title' => 'Bukti Pembayaran Diunggah',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
    }

    public function test_payment_confirmation_creates_notification_and_ticket(): void
    {
        $booking = $this->createPendingBooking();

        $this->actingAs($this->pendaki);
        $this->post("/payment/upload-proof/{$booking->uuid}", [
            'payment_method' => 'bca',
            'proof_of_transfer' => \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg', 200, 200),
        ]);

        $this->actingAs($this->superAdmin);
        $this->post("/basecamp/booking/{$booking->uuid}/confirm");

        $this->assertDatabaseHas('tickets', [
            'booking_id' => $booking->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->pendaki->id,
            'title' => 'Pembayaran Lunas - Pilih Basecamp',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
    }

    public function test_notifications_appear_on_user_dashboard(): void
    {
        $booking = $this->createPendingBooking();

        Notification::create([
            'user_id' => $this->pendaki->id,
            'title' => 'Test Notifikasi',
            'message' => 'Pesan test',
            'type' => 'success',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);

        $this->actingAs($this->pendaki);
        $response = $this->get('/dashboard/notifications');

        $response->assertStatus(200);
        $response->assertSee('Test Notifikasi');
        $response->assertSee('Pesan test');
    }

    public function test_unread_notification_count(): void
    {
        $booking = $this->createPendingBooking();

        Notification::create([
            'user_id' => $this->pendaki->id,
            'title' => 'Notif 1',
            'message' => 'Pesan 1',
            'type' => 'info',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);
        Notification::create([
            'user_id' => $this->pendaki->id,
            'title' => 'Notif 2',
            'message' => 'Pesan 2',
            'type' => 'info',
            'reference_type' => 'booking',
            'reference_id' => $booking->id,
        ]);

        $this->actingAs($this->pendaki);
        $response = $this->getJson('/dashboard/notifications/unread-count');

        $response->assertJson(['count' => 3]);
    }

    public function test_notification_broadcast_event_is_dispatched(): void
    {
        Event::fake([NotificationBroadcast::class]);

        $booking = $this->createPendingBooking();

        Event::assertDispatched(NotificationBroadcast::class, function ($event) {
            return str_contains($event->title, 'Booking');
        });
    }

    public function test_ticket_shows_booking_created_time(): void
    {
        $booking = $this->createPendingBooking();
        $member = $booking->members()->first();

        $booking->update(['status' => 'confirmed']);

        Ticket::create([
            'booking_id' => $booking->id,
            'booking_member_id' => $member->id,
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'status' => 'active',
        ]);

        $this->actingAs($this->pendaki);
        $response = $this->get("/dashboard/ticket/{$booking->uuid}");

        $response->assertStatus(200);
        $response->assertSee($booking->created_at->format('H:i'));
        $response->assertSee('WIB');
    }

    public function test_pending_booking_does_not_create_ticket(): void
    {
        $booking = $this->createPendingBooking();

        $this->actingAs($this->pendaki);
        $response = $this->get("/dashboard/ticket/{$booking->uuid}");

        $response->assertRedirect();
    }

    protected function createPendingBooking(): Booking
    {
        $response = $this->actingAs($this->pendaki)->post('/booking/checkout', [
            'package_id' => $this->package->id,
            'check_in_date' => $this->checkInDate->format('Y-m-d'),
            'group_size' => 1,
            'members' => [
                [
                    'name' => 'Solo Hiker',
                    'nik' => '1234567890123456',
                    'phone' => '081234567890',
                    'gender' => 'male',
                    'is_leader' => true,
                    'address' => 'Test',
                    'emergency_contact_name' => 'EC',
                    'emergency_contact_phone' => '081234567899',
                    'emergency_contact_relation' => 'family',
                    'ktp' => \Illuminate\Http\UploadedFile::fake()->image('ktp.jpg'),
                ],
            ],
            'agree_terms' => 'on',
        ]);

        return Booking::where('user_id', $this->pendaki->id)->first();
    }
}
