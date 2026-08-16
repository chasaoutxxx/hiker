<?php

namespace App\Jobs;

use App\Domain\Booking\Models\Booking;
use App\Helpers\NotificationHelper;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

use Illuminate\Foundation\Bus\Dispatchable;

class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public string $type;
    public Booking $booking;
    public ?array $extra;

    public function __construct(string $type, Booking $booking, ?array $extra = null)
    {
        $this->type = $type;
        $this->booking = $booking;
        $this->extra = $extra;
    }

    public function handle(): void
    {
        match ($this->type) {
            'booking_created' => NotificationHelper::bookingCreated($this->booking),
            'payment_uploaded' => NotificationHelper::paymentUploaded($this->booking),
            'payment_confirmed' => NotificationHelper::paymentConfirmed($this->booking),
            'payment_rejected' => NotificationHelper::paymentRejected($this->booking, $this->extra['reason'] ?? ''),
            'ticket_info' => NotificationHelper::ticketInfoSent($this->booking),
            'booking_expired' => NotificationHelper::bookingExpired($this->booking),
            'booking_rescheduled' => NotificationHelper::bookingRescheduled($this->booking),
            'refund_processed' => NotificationHelper::refundProcessed($this->booking),
            default => null,
        };
    }
}
