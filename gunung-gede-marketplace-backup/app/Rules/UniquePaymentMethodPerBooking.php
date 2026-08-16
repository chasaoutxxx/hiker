<?php

namespace App\Rules;

use App\Domain\Booking\Models\Booking;
use App\Domain\Payment\Models\Payment;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Guard Multi-Payment Rule
 * 
 * Mencegah user menambahkan pembayaran dengan metode yang sama
 * untuk booking yang sama (sebelum pembayaran sebelumnya dikonfirmasi atau ditolak).
 * 
 * Usage:
 * 'payment_method' => [
 *     'required',
 *     'in:bca,dana,gopay,manual',
 *     new UniquePaymentMethodPerBooking($booking->id),
 * ]
 */
class UniquePaymentMethodPerBooking implements ValidationRule
{
    protected $bookingId;
    
    public function __construct($bookingId)
    {
        $this->bookingId = $bookingId;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Cek apakah sudah ada pending payment dengan metode yang sama
        $existingPayment = Payment::where('booking_id', $this->bookingId)
            ->where('payment_method', $value)
            ->whereIn('status', ['pending', 'waiting_confirmation'])
            ->exists();

        if ($existingPayment) {
            $fail("Metode pembayaran {$value} sudah pernah digunakan untuk pesanan ini. Silakan tunggu konfirmasi atau coba metode lain.");
        }
    }
}
