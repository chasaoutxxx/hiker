<?php

namespace App\Console\Commands;

use App\Domain\Booking\Models\Booking;
use App\Helpers\BookingHelper;
use Illuminate\Console\Command;

class CancelExpiredBookings extends Command
{
    protected $signature = 'bookings:cancel-expired';

    protected $description = 'Otomatis batalkan booking status pending yang sudah melewati batas waktu pembayaran dan kembalikan kuotanya.';

    public function handle()
    {
        $this->info('Memulai pengecekan booking kedaluwarsa...');

        $deadlineHours = (float) \App\Domain\Settings\Models\Setting::getValue('payment_deadline_hours', 1);

        $count = 0;
        Booking::where('status', 'pending')
            ->where('created_at', '<=', now()->subHours($deadlineHours))
            ->chunk(50, function ($bookings) use (&$count) {
                foreach ($bookings as $booking) {
                    // Bookings with a pending iPaymu payment are finalized via the
                    // webhook/returnUrl, so they are simply cancelled here once past
                    // the payment deadline.
                    $result = BookingHelper::expireBooking($booking);
                    if ($result) {
                        $count++;
                        $this->line("Booking {$booking->booking_code} berhasil dibatalkan.");
                    }
                }
            });

        $this->info("Pengecekan selesai. Total {$count} booking telah dibatalkan.");
        return Command::SUCCESS;
    }
}
