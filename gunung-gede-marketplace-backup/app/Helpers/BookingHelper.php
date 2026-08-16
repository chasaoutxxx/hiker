<?php

namespace App\Helpers;

use App\Domain\Booking\Models\Booking;
use App\Domain\Quota\Models\Quota;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Helpers\NotificationHelper;
use App\Domain\Cashback\Models\UserCashback;

class BookingHelper
{
    public static function expireBooking(Booking $booking)
    {
        return DB::transaction(function () use ($booking) {
            // Re-fetch with lock to prevent race conditions
            $locked = Booking::where('id', $booking->id)->lockForUpdate()->first();
            if (!$locked || $locked->status !== 'pending') {
                return false;
            }
            $booking = $locked;

            self::restoreQuotaAndRentals($booking);
            self::restoreCashbackUse($booking);

            $booking->update([
                'status' => 'cancelled',
                'cancellation_reason' => 'Batas waktu pembayaran telah habis (Otomatis dibatalkan oleh sistem).',
                'cancelled_at' => now(),
            ]);

            $booking->payments()->where('status', 'pending')->update([
                'status' => 'expired',
            ]);

            // Void any active tickets
            $booking->tickets()->where('status', 'active')->update(['status' => 'cancelled']);

            Log::info("Booking {$booking->booking_code} otomatis kedaluwarsa dan dibatalkan (kuota dikembalikan).");

            try {
                NotificationHelper::bookingExpired($booking);
            } catch (\Exception $e) {
                Log::warning('Gagal kirim notif expired: ' . $e->getMessage());
            }

            return true;
        });
    }

    public static function restoreQuotaAndRentals(Booking $booking)
    {
        $quota = Quota::where('basecamp_id', $booking->basecamp_id)
            ->where('date', $booking->check_in_date)
            ->lockForUpdate()
            ->first();

        if ($quota) {
            $memberCount = $booking->members()->count();
            // API bookings may omit members (group_size still recorded); fall back
            // to group_size so quota is fully restored and no slot leaks.
            if ($memberCount === 0) {
                $memberCount = (int) ($booking->group_size ?? 1);
            }
            $newQuotaUsed = max(0, $quota->quota_used - $memberCount);
            $quota->update(['quota_used' => $newQuotaUsed]);
        }

        // Restore Rentals
        $rentals = $booking->rentals()->with('rentalItem')->get();
        foreach ($rentals as $rental) {
            if ($rental->rentalItem) {
                // We don't need lockForUpdate on the select if we just use increment()
                // increment() runs a single atomic UPDATE query: SET stock = stock + quantity
                $rental->rentalItem->increment('stock', $rental->quantity);
            }
        }
    }

    /**
     * Basecamp share for a booking split into package + rental portions.
     * Package = unit_cost x members (fallback group_size for API bookings without
     * member rows). Rental = booking_rentals subtotal (rentals are the basecamp's right).
     */
    public static function basecampRevenueBreakdown(Booking $booking): array
    {
        $memberCount = $booking->members_count ?? $booking->members()->count();
        if ($memberCount === 0) {
            $memberCount = max(1, (int) ($booking->group_size ?? 1));
        }

        $packageAmount = (float) ($booking->unit_cost ?? 0) * $memberCount;
        $rentalAmount = isset($booking->rentals_sum_subtotal)
            ? (float) $booking->rentals_sum_subtotal
            : (float) $booking->rentals()->sum('subtotal');

        return [
            'package_amount' => $packageAmount,
            'rental_amount' => $rentalAmount,
            'total' => $packageAmount + $rentalAmount,
        ];
    }

    /**
     * Basecamp share for a booking: package cost (unit_cost x members) plus the
     * rental equipment subtotal (rentals are the basecamp's right/hak).
     */
    public static function basecampRevenueAmount(Booking $booking): float
    {
        return self::basecampRevenueBreakdown($booking)['total'];
    }

    /**
     * Return 'use' cashback records so the balance is restored when a booking
     * is cancelled/expired/rejected/refunded. Earn records for already-confirmed
     * bookings are handled separately by payment reversal logic.
     */
    public static function restoreCashbackUse(Booking $booking): void
    {
        UserCashback::where('booking_id', $booking->id)
            ->where('type', 'use')
            ->delete();
    }

    /**
     * Reverse any cashback/referral 'earn' awarded for a booking when it is
     * refunded. Refunded bookings should not leave the user with both the
     * money AND the reward (double-dip). Guards the reversal so it is safe to
     * call multiple times.
     */
    public static function reverseEarnedRewards(Booking $booking): void
    {
        UserCashback::where('booking_id', $booking->id)
            ->where('type', 'earn')
            ->delete();
    }

    /**
     * Award cashback (percent of paid amount) and referral bonus to the referrer.
     * Single source of truth shared by web confirm, basecamp API confirm & simulate.
     * Guards: cashback once per booking; referral once per referred user (name).
     */
    public static function awardRewards(Booking $booking): void
    {
        // Auto-earn cashback when payment confirmed
        if (\App\Domain\Settings\Models\Setting::getValue('cashback_active', '0') === '1') {
            $percent = (float) \App\Domain\Settings\Models\Setting::getValue('cashback_percent', '2');
            $cashbackAmount = (int) (($booking->total_amount - ($booking->cashback_used ?? 0)) * $percent / 100);
            $cashbackEarned = (int) (($booking->total_amount - ($booking->cashback_used ?? 0)) * $percent / 100);
            $alreadyEarned = UserCashback::where('booking_id', $booking->id)
                ->where('type', 'earn')
                ->where('description', 'LIKE', 'Cashback %')
                ->exists();
            $user = $booking->user;
            if ($cashbackEarned > 0 && !$alreadyEarned) {
                $cashbackData = [
                    'user_id' => $user->id,
                    'amount' => $cashbackEarned,
                    'type' => 'earn',
                    'description' => "Cashback dari pemesanan {$booking->booking_code}",
                    'booking_id' => $booking->id,
                ];
                // Saldo cashback bisa diberi masa berlaku (bulan) oleh admin; 0 = tidak kadaluarsa
                $expiryMonths = (int) \App\Domain\Settings\Models\Setting::getValue('balance_expiry_months', '0');
                if ($expiryMonths > 0) {
                    $cashbackData['expires_at'] = now()->addMonths($expiryMonths);
                }
                UserCashback::create($cashbackData);

                try {
                    NotificationHelper::cashbackEarned($user, $cashbackEarned, $booking->booking_code);
                } catch (\Exception $e) {
                    Log::warning('Notif cashback gagal: ' . $e->getMessage());
                }
            }
        }

        // Auto-award referral bonus to referrer when referred user completes 1st paid booking
        $hiker = $booking->user;
        if ($hiker && $hiker->referred_by_id) {
            try {
                $config = \App\Http\Controllers\Api\ReferralController::getReferralConfig();
                if (!empty($config['is_enabled'])) {
                    $referrerId = $hiker->referred_by_id;
                    $alreadyAwarded = UserCashback::where('user_id', $referrerId)
                        ->where('description', 'LIKE', "%Bonus Referral: {$hiker->name}%")
                        ->exists();
                    if (!$alreadyAwarded) {
                        // Percentage mode: bonus = % of first booking total; otherwise fixed nominal
                        if (($config['reward_type'] ?? 'fixed') === 'percentage') {
                            $percent = (float) ($config['reward_percent'] ?? 0);
                            $rewardAmount = (int) round(($booking->total_amount ?? 0) * $percent / 100);
                        } else {
                            $rewardAmount = (int) ($config['reward_per_person'] ?? 0);
                        }
                        if ($rewardAmount > 0) {
                            $cashbackData = [
                                'user_id' => $referrerId,
                                'amount' => $rewardAmount,
                                'type' => 'earn',
                                'description' => "Bonus Referral: {$hiker->name} (Booking Pertama)",
                                'booking_id' => $booking->id,
                            ];
                            // Bonus referral ikut masa berlaku saldo (bulan) yang sama dengan cashback; 0 = tidak kadaluarsa
                            $expiryMonths = (int) \App\Domain\Settings\Models\Setting::getValue('balance_expiry_months', '0');
                            if ($expiryMonths > 0) {
                                $cashbackData['expires_at'] = now()->addMonths($expiryMonths);
                            }
                            UserCashback::create($cashbackData);

                            $referrerUser = \App\Domain\Auth\Models\User::find($referrerId);
                            if ($referrerUser) {
                                NotificationHelper::referralBonusEarned($referrerUser, $hiker, $rewardAmount);
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Referral bonus failed: ' . $e->getMessage());
            }
        }
    }

    public static function checkAndExpireOverdueBookings()
    {
        $deadlineHours = (float) \App\Domain\Settings\Models\Setting::getValue('payment_deadline_hours', 1);
        Booking::where('status', 'pending')
            ->where('created_at', '<=', now()->subHours($deadlineHours))
            ->chunkById(50, function ($overdueBookings) {
                foreach ($overdueBookings as $booking) {
                    try {
                        self::expireBooking($booking);
                    } catch (\Exception $e) {
                        Log::error("Failed to auto-expire booking {$booking->id}: " . $e->getMessage());
                    }
                }
            });
    }

    public static function generateTicketPdfUrl(Booking $booking): string
    {
        $booking->loadMissing(['basecamp.trail', 'package', 'members.ticket', 'tickets', 'payments']);

        $storageDir = storage_path('app/public/tickets');
        if (!file_exists($storageDir)) {
            mkdir($storageDir, 0755, true);
        }

        $fileName = 'e-tiket-' . $booking->booking_code . '.pdf';
        $filePath = $storageDir . '/' . $fileName;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('dashboard.user.ticket-pdf', compact('booking'));
        file_put_contents($filePath, $pdf->output());

        $baseUrl = config('app.url');
        if (empty($baseUrl) || $baseUrl === 'http://localhost') {
            $baseUrl = 'https://gedebooking.com';
        }

        return rtrim($baseUrl, '/') . '/storage/tickets/' . $fileName;
    }
}
