<?php

namespace App\Console\Commands;

use App\Domain\Booking\Models\Booking;
use App\Helpers\BookingHelper;
use Illuminate\Console\Command;

class ExpirePendingBookings extends Command
{
    protected $signature = 'bookings:expire-pending';

    protected $description = 'Expire pending bookings that have passed the payment deadline';

    public function handle()
    {
        $deadlineHours = (float) \App\Domain\Settings\Models\Setting::getValue('payment_deadline_hours', 1);

        $expired = Booking::where('status', 'pending')
            ->where('created_at', '<=', now()->subHours($deadlineHours))
            ->get();

        $count = 0;
        foreach ($expired as $booking) {
            try {
                BookingHelper::expireBooking($booking);
                $count++;
            } catch (\Exception $e) {
                $this->error("Failed to expire booking {$booking->id}: {$e->getMessage()}");
            }
        }

        $this->info("Expired {$count} pending bookings.");
    }
}
