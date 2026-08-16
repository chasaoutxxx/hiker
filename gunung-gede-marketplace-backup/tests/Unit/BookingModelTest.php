<?php

namespace Tests\Unit;

use App\Domain\Auth\Models\User;
use App\Domain\Basecamp\Models\Basecamp;
use App\Domain\Booking\Models\Booking;
use App\Domain\Package\Models\Package;
use App\Domain\Trail\Models\Trail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_has_uuid_on_create()
    {
        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $package = Package::factory()->create(['basecamp_id' => $basecamp->id]);
        $user = User::factory()->pendaki()->create();

        $booking = Booking::create([
            'user_id' => $user->id,
            'basecamp_id' => $basecamp->id,
            'package_id' => $package->id,
            'booking_code' => 'GGM-TEST123',
            'check_in_date' => now()->addWeek()->format('Y-m-d'),
            'subtotal' => 100000,
            'tax' => 1000,
            'total_amount' => 101000,
            'status' => 'pending',
        ]);

        $this->assertNotNull($booking->uuid);
        $this->assertTrue(\Illuminate\Support\Str::isUuid($booking->uuid));
    }

    public function test_booking_has_booking_code_on_create()
    {
        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $package = Package::factory()->create(['basecamp_id' => $basecamp->id]);
        $user = User::factory()->pendaki()->create();

        $booking = Booking::create([
            'user_id' => $user->id,
            'basecamp_id' => $basecamp->id,
            'package_id' => $package->id,
            'check_in_date' => now()->addWeek()->format('Y-m-d'),
            'subtotal' => 100000,
            'tax' => 1000,
            'total_amount' => 101000,
            'status' => 'pending',
        ]);

        $this->assertNotNull($booking->booking_code);
        $this->assertStringStartsWith('GGM-', $booking->booking_code);
    }

    public function test_booking_member_belongs_to_booking()
    {
        $trail = Trail::factory()->create();
        $basecamp = Basecamp::factory()->create(['trail_id' => $trail->id]);
        $package = Package::factory()->create(['basecamp_id' => $basecamp->id]);
        $user = User::factory()->pendaki()->create();

        $booking = Booking::create([
            'user_id' => $user->id,
            'basecamp_id' => $basecamp->id,
            'package_id' => $package->id,
            'booking_code' => 'GGM-REL',
            'check_in_date' => now()->addWeek()->format('Y-m-d'),
            'subtotal' => 100000,
            'tax' => 1000,
            'total_amount' => 101000,
            'status' => 'pending',
        ]);

        $member = $booking->members()->create([
            'name' => 'Test Member',
            'nik' => '1234567890123456',
            'gender' => 'male',
            'is_leader' => true,
        ]);

        $this->assertEquals($booking->id, $member->booking_id);
        $this->assertEquals('Test Member', $booking->getLeaderAttribute()->name);
    }
}
