<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Domain\Booking\Models\Booking;
use App\Domain\Payment\Models\Payment;
use App\Domain\Ticket\Models\Ticket;
use App\Domain\Quota\Models\Quota;
use App\Domain\Settings\Models\Setting;
use App\Domain\Finance\Models\BasecampRevenue;
use App\Helpers\ImageHelper;
use App\Helpers\BookingHelper;
use App\Helpers\NotificationHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    public function paymentPage($uuid)
    {
        $booking = Booking::where('uuid', $uuid)->where('user_id', Auth::id())->with('basecamp', 'package', 'members', 'payments', 'rentals.rentalItem')->firstOrFail();

        $deadlineHours = (int) Setting::getValue('payment_deadline_hours', 1);

        if ($booking->status === 'pending' && $booking->created_at->addHours($deadlineHours)->isPast()) {
            BookingHelper::expireBooking($booking);
            return redirect()->route('booking.success', $booking->uuid)->with('error', 'Batas waktu pembayaran ' . $deadlineHours . ' jam telah habis. Pesanan ini telah otomatis dibatalkan.');
        }

        if (!in_array($booking->status, ['pending', 'menunggu_konfirmasi', 'ditolak'])) {
            return redirect()->route('booking.success', $booking->uuid);
        }

        $bcaActive = Setting::getValue('payment_bca_active', '1') === '1';
        $danaActive = Setting::getValue('payment_dana_active', '1') === '1';
        $gopayActive = Setting::getValue('payment_gopay_active', '1') === '1';
        $qrisActive = Setting::getValue('payment_qris_active', '0') === '1';
        $bcaNumber = Setting::getValue('payment_bca_number', '');
        $bcaName = Setting::getValue('payment_bca_name', '');
        $danaNumber = Setting::getValue('payment_dana_number', '');
        $danaName = Setting::getValue('payment_dana_name', '');
        $gopayNumber = Setting::getValue('payment_gopay_number', '');
        $gopayName = Setting::getValue('payment_gopay_name', '');
        $qrisImagePath = Setting::getValue('payment_qris_image', '');
        $qrisNumber = Setting::getValue('payment_qris_number', '');
        $qrisName = Setting::getValue('payment_qris_name', '');

        $ipaymuActive = Setting::getValue('ipaymu_active', '0') === '1';

        $qrisImageUrl = '';
        if ($qrisActive && $qrisImagePath !== '') {
            $qrisImageUrl = \App\Helpers\ImageHelper::getUrl($qrisImagePath);
        }

        return view('payment.show', compact(
            'booking', 'bcaActive', 'danaActive', 'gopayActive', 'qrisActive',
            'bcaNumber', 'bcaName', 'danaNumber', 'danaName', 'gopayNumber', 'gopayName', 'qrisImageUrl', 'qrisNumber', 'qrisName', 'ipaymuActive', 'deadlineHours'
        ));
    }

    public function uploadProof($uuid, Request $request)
    {
        $booking = Booking::where('uuid', $uuid)->where('user_id', Auth::id())->with('members')->firstOrFail();

        // Auto-cancel stale online gateway pending payment attempts if user chooses to upload a manual transfer proof
        $booking->payments()
            ->where('payment_gateway', 'ipaymu')
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        $request->validate([
            'payment_method' => [
                'required',
                'in:bca,dana,gopay,qris,manual',
                new \App\Rules\UniquePaymentMethodPerBooking($booking->id),
            ],
            'proof_of_transfer' => 'required|image|max:5120',
        ]);

        $proofPath = ImageHelper::uploadWebp($request->file('proof_of_transfer'), 'proofs', disk: 'local');

        try {
            DB::transaction(function () use ($booking, $request, $proofPath) {
                // Re-fetch with lock to prevent race conditions
                $locked = Booking::where('id', $booking->id)->lockForUpdate()->first();
                if (!$locked) {
                    throw new \RuntimeException('Booking tidak ditemukan.');
                }
                $booking = $locked;

                if ($booking->status !== 'pending') {
                    throw new \RuntimeException('Status booking tidak valid untuk upload bukti pembayaran.');
                }

                $deadlineHours = (int) Setting::getValue('payment_deadline_hours', 1);
                if ($booking->created_at->addHours($deadlineHours)->isPast()) {
                    BookingHelper::expireBooking($booking);
                    throw new \RuntimeException('Batas waktu pembayaran ' . $deadlineHours . ' jam telah habis.');
                }

                if ($booking->payments()->where('status', 'success')->lockForUpdate()->exists()) {
                    throw new \RuntimeException('Pembayaran untuk booking ini sudah berhasil.');
                }

                if ($booking->payments()->where('status', 'pending')->whereNotNull('proof_of_transfer')->lockForUpdate()->exists()) {
                    throw new \RuntimeException('Bukti pembayaran sudah pernah diunggah. Silakan tunggu konfirmasi admin.');
                }

                // Guard: Prevent duplicate payment method
                $duplicateMethod = $booking->payments()
                    ->where('payment_method', $request->payment_method)
                    ->whereIn('status', ['pending', 'waiting_confirmation'])
                    ->lockForUpdate()
                    ->exists();

                if ($duplicateMethod) {
                    throw new \RuntimeException(
                        "Metode pembayaran {$request->payment_method} sudah pernah digunakan untuk pesanan ini. " .
                        "Silakan tunggu konfirmasi atau gunakan metode pembayaran lain."
                    );
                }

                $existingPayment = $booking->payments()
                    ->where('status', 'pending')
                    ->whereNull('proof_of_transfer')
                    ->lockForUpdate()
                    ->first();

                if ($existingPayment) {
                    $existingPayment->update([
                        'payment_method' => $request->payment_method,
                        'payment_gateway' => 'manual_transfer',
                        'amount' => $booking->total_amount,
                        'proof_of_transfer' => $proofPath,
                        'updated_by' => Auth::id(),
                    ]);
                } else {
                    Payment::create([
                        'booking_id' => $booking->id,
                        'payment_method' => $request->payment_method,
                        'payment_gateway' => 'manual_transfer',
                        'transaction_id' => 'TX-' . strtoupper(uniqid()),
                        'amount' => $booking->total_amount,
                        'status' => 'pending',
                        'proof_of_transfer' => $proofPath,
                        'created_by' => Auth::id(),
                    ]);
                }

                $booking->update([
                    'status' => 'menunggu_konfirmasi',
                    'updated_by' => Auth::id(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        NotificationHelper::paymentUploaded($booking);

        return redirect()->route('booking.success', $booking->uuid)
            ->with('success', 'Bukti pembayaran berhasil diunggah. Silakan tunggu konfirmasi dari admin/basecamp.');
    }

    public function confirmPayment($uuid, Request $request)
    {
        $user = Auth::user();
        if (!$user->hasRole('super_admin')) {
            abort(403);
        }

        $lock = Cache::lock('payment-processing:' . $uuid, 30);
        if (!$lock->get()) {
            $msg = 'Pembayaran sedang diproses oleh sistem lain. Silakan coba lagi.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 429);
            }
            return back()->with('error', $msg);
        }

        try {
            DB::transaction(function () use ($uuid) {
                $booking = Booking::where('uuid', $uuid)
                    ->with(['members'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!in_array($booking->status, ['pending', 'menunggu_konfirmasi'], true)) {
                    throw new \RuntimeException('Status booking tidak valid untuk dikonfirmasi.');
                }

                $payment = $booking->payments()
                    ->whereIn('status', ['pending', 'waiting_confirmation'])
                    ->orderByRaw("CASE WHEN payment_gateway='manual_transfer' THEN 0 ELSE 1 END")
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if (!$payment) {
                    $payment = $booking->payments()->lockForUpdate()->latest()->first();
                }

                if (!$payment) {
                    throw new \RuntimeException('Tidak ada pembayaran pending yang ditemukan untuk booking ini.');
                }

                $payment->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'updated_by' => Auth::id(),
                ]);

                $booking->update([
                    'status' => 'lunas',
                    'confirmed_by' => Auth::id(),
                    'confirmed_at' => now(),
                    'updated_by' => Auth::id(),
                ]);

                if (!$booking->tickets()->where('status', 'active')->exists()) {
                    foreach ($booking->members as $member) {
                        Ticket::create([
                            'booking_id' => $booking->id,
                            'booking_member_id' => $member->id,
                            'status' => 'active',
                            'created_by' => Auth::id(),
                        ]);
                    }
                }

                if (!BasecampRevenue::where('booking_id', $booking->id)->exists()) {
                    BasecampRevenue::create([
                        'basecamp_id' => $booking->basecamp_id,
                        'booking_id' => $booking->id,
                        'amount' => BookingHelper::basecampRevenueAmount($booking),
                        'recorded_at' => now(),
                    ]);
                }

                // Auto-earn cashback when payment confirmed
                if (\App\Domain\Settings\Models\Setting::getValue('cashback_active', '0') === '1') {
                    $percent = (float) \App\Domain\Settings\Models\Setting::getValue('cashback_percent', '2');
                    $cashbackAmount = (int) (($booking->total_amount - ($booking->cashback_used ?? 0)) * $percent / 100);
                    if ($cashbackAmount > 0) {
                        \App\Domain\Cashback\Models\UserCashback::create([
                            'user_id' => $booking->user_id,
                            'amount' => $cashbackAmount,
                            'type' => 'earn',
                            'description' => "Cashback {$percent}% booking {$booking->booking_code}",
                            'booking_id' => $booking->id,
                        ]);
                    }
                }

                // Auto-award referral bonus to referrer when referred user completes 1st paid booking
                $hiker = $booking->user;
                if ($hiker && $hiker->referred_by_id) {
                    $config = \App\Http\Controllers\Api\ReferralController::getReferralConfig();
                    if (!empty($config['is_enabled'])) {
                        $referrerId = $hiker->referred_by_id;
                        $alreadyAwarded = \App\Domain\Cashback\Models\UserCashback::where('user_id', $referrerId)
                            ->where('description', 'LIKE', "%Bonus Referral: {$hiker->name}%")
                            ->exists();

                        if (!$alreadyAwarded) {
                            $rewardAmount = $config['reward_per_person'];
                            if ($rewardAmount > 0) {
                                \App\Domain\Cashback\Models\UserCashback::create([
                                    'user_id' => $referrerId,
                                    'amount' => $rewardAmount,
                                    'type' => 'earn',
                                    'description' => "Bonus Referral: {$hiker->name} (Booking Pertama)",
                                    'booking_id' => $booking->id,
                                ]);
                            }
                        }
                    }
                }
            });
        } catch (\RuntimeException $e) {
            $lock->release();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $lock->release();

        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        NotificationHelper::paymentConfirmed($booking);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Pembayaran booking {$booking->booking_code} berhasil dikonfirmasi. Tiket telah diterbitkan.",
                'booking_uuid' => $booking->uuid,
            ]);
        }

        return back()->with('success', "Pembayaran booking {$booking->booking_code} berhasil dikonfirmasi. Tiket telah diterbitkan.");
    }

    public function rejectPayment($uuid, Request $request)
    {
        $user = Auth::user();
        if (!$user->hasRole('super_admin')) {
            abort(403);
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $lock = Cache::lock('payment-processing:' . $uuid, 30);
        if (!$lock->get()) {
            return back()->with('error', 'Pembayaran sedang diproses oleh sistem lain. Silakan coba lagi.');
        }

        try {
            DB::transaction(function () use ($uuid, $request) {
                $booking = Booking::where('uuid', $uuid)
                    ->with(['members'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!in_array($booking->status, ['pending', 'menunggu_konfirmasi'], true)) {
                    throw new \RuntimeException('Status booking tidak valid untuk ditolak.');
                }

                $payment = $booking->payments()->where('status', 'pending')->lockForUpdate()->latest()->first();
                if ($payment) {
                    $payment->update([
                        'status' => 'failed',
                        'updated_by' => Auth::id(),
                    ]);
                }

                $quota = Quota::where('basecamp_id', $booking->basecamp_id)
                    ->where('date', $booking->check_in_date)
                    ->lockForUpdate()
                    ->first();
                if ($quota) {
                    $memberCount = $booking->members->count();
                    $quota->decrement('quota_used', $memberCount);
                }

                $booking->update([
                    'status' => 'ditolak',
                    'cancellation_reason' => $request->rejection_reason,
                    'cancelled_at' => now(),
                    'cancelled_by' => Auth::id(),
                    'updated_by' => Auth::id(),
                ]);
            });
        } catch (\RuntimeException $e) {
            $lock->release();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        $lock->release();

        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        NotificationHelper::paymentRejected($booking, $request->rejection_reason);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Booking {$booking->booking_code} ditolak. Kuota telah dikembalikan.",
                'booking_uuid' => $booking->uuid,
            ]);
        }

        return back()->with('success', "Booking {$booking->booking_code} ditolak. Kuota telah dikembalikan.");
    }

    public function processRefund($uuid, Request $request)
    {
        $user = Auth::user();
        if (!$user->hasRole('super_admin')) {
            abort(403);
        }

        $request->validate([
            'refund_amount' => 'required|numeric|min:0|max:' . Booking::where('uuid', $uuid)->value('total_amount'),
            'refund_notes'  => 'nullable|string|max:500',
        ]);

        $booking = Booking::where('uuid', $uuid)->firstOrFail();

        try {
            $this->performRefund($booking, (float) $request->refund_amount, $request->refund_notes);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('processRefund failed: ' . $e->getMessage(), ['uuid' => $uuid]);
            return back()->with('error', 'Terjadi kesalahan sistem saat memproses refund. Silakan coba lagi.');
        }

        $booking->refresh();
        NotificationHelper::refundProcessed($booking);

        return back()->with('success', "Refund sebesar Rp " . number_format($request->refund_amount, 0, ',', '.') . " untuk booking {$booking->booking_code} berhasil diproses. Booking telah dibatalkan.");
    }

    /**
     * Toggle "Terima Pengajuan Refund" pada sebuah booking (super admin).
     */
    public function toggleRefundRequest($uuid)
    {
        $user = Auth::user();
        if (!$user->hasRole('super_admin')) {
            abort(403);
        }

        $booking = Booking::where('uuid', $uuid)->firstOrFail();
        $booking->update([
            'refund_request_allowed' => !$booking->refund_request_allowed,
        ]);

        if ($booking->refund_request_allowed) {
            NotificationHelper::refundRequestEnabled($booking);
        }

        return back()->with('success', $booking->refund_request_allowed
            ? "Pengajuan refund untuk {$booking->booking_code} diaktifkan. User kini dapat mengajukan refund di aplikasi."
            : "Pengajuan refund untuk {$booking->booking_code} dinonaktifkan.");
    }

    /**
     * Setujui pengajuan refund user (super admin) — menjalankan refund penuh.
     */
    public function approveRefundRequest($id, Request $request)
    {
        $user = Auth::user();
        if (!$user->hasRole('super_admin')) {
            abort(403);
        }

        $refundRequest = \App\Domain\Booking\Models\RefundRequest::with('booking')->findOrFail($id);
        $booking = $refundRequest->booking;

        if ($refundRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan refund ini sudah diproses sebelumnya.');
        }

        $request->validate([
            'refund_amount' => 'required|numeric|min:0|max:' . $booking->total_amount,
            'refund_notes'  => 'nullable|string|max:500',
        ]);

        try {
            $this->performRefund($booking, (float) $request->refund_amount, $request->refund_notes);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('approveRefundRequest failed: ' . $e->getMessage(), ['id' => $id]);
            return back()->with('error', 'Terjadi kesalahan sistem saat memproses refund. Silakan coba lagi.');
        }

        $refundRequest->update([
            'status' => 'approved',
            'admin_note' => $request->refund_notes,
            'processed_at' => now(),
            'processed_by' => Auth::id(),
        ]);

        $booking->refresh();
        NotificationHelper::refundProcessed($booking);

        return back()->with('success', "Refund {$booking->booking_code} disetujui dan diproses.");
    }

    /**
     * Tolak pengajuan refund user (super admin).
     */
    public function rejectRefundRequest($id, Request $request)
    {
        $user = Auth::user();
        if (!$user->hasRole('super_admin')) {
            abort(403);
        }

        $refundRequest = \App\Domain\Booking\Models\RefundRequest::with('booking')->findOrFail($id);
        $booking = $refundRequest->booking;

        if ($refundRequest->status !== 'pending') {
            return back()->with('error', 'Pengajuan refund ini sudah diproses sebelumnya.');
        }

        $request->validate([
            'admin_note' => 'nullable|string|max:500',
        ]);

        $refundRequest->update([
            'status' => 'rejected',
            'admin_note' => $request->admin_note,
            'processed_at' => now(),
            'processed_by' => Auth::id(),
        ]);

        NotificationHelper::refundRequestRejected($booking, $request->admin_note ?? '');

        return back()->with('success', "Pengajuan refund {$booking->booking_code} ditolak.");
    }

    /**
     * Daftar pengajuan refund (super admin).
     */
    public function refundRequests()
    {
        $user = Auth::user();
        if (!$user->hasRole('super_admin')) {
            abort(403);
        }

        $requests = \App\Domain\Booking\Models\RefundRequest::with(['booking.basecamp', 'booking.package', 'user'])
            ->orderByDesc('created_at')
            ->get();

        return view('dashboard.admin.refund-requests.index', compact('requests'));
    }

    private function performRefund(Booking $booking, float $refundAmount, ?string $refundNotes): void
    {
        $lock = Cache::lock('payment-processing:' . $booking->uuid, 30);
        if (!$lock->get()) {
            throw new \RuntimeException('Refund sedang diproses oleh sistem lain. Silakan coba lagi.');
        }

        try {
            DB::transaction(function () use ($booking, $refundAmount, $refundNotes) {
                $booking = Booking::where('uuid', $booking->uuid)
                    ->with(['members'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!in_array($booking->status, ['confirmed', 'lunas', 'completed'])) {
                    throw new \RuntimeException('Refund hanya dapat diproses untuk booking dengan status confirmed, lunas, atau completed.');
                }

                if ($booking->refund_amount > 0 || $booking->refunded_at !== null) {
                    throw new \RuntimeException('Refund sudah pernah diproses untuk booking ini.');
                }

                \App\Helpers\BookingHelper::restoreQuotaAndRentals($booking);
                \App\Helpers\BookingHelper::restoreCashbackUse($booking);
                \App\Helpers\BookingHelper::reverseEarnedRewards($booking);

                Ticket::where('booking_id', $booking->id)
                    ->whereIn('status', ['active', 'checked_in'])
                    ->update(['status' => 'cancelled']);

                $paidPayment = $booking->payments()
                    ->where('status', 'paid')
                    ->lockForUpdate()
                    ->latest()
                    ->first();
                if ($paidPayment) {
                    $paidPayment->update([
                        'status'     => 'refunded',
                        'updated_by' => Auth::id(),
                    ]);
                }

                // Reverse any recorded basecamp revenue (refunded bookings earn nothing)
                \App\Domain\Finance\Models\BasecampRevenue::where('booking_id', $booking->id)->delete();

                $booking->update([
                    'status'              => 'cancelled',
                    'refund_amount'       => $refundAmount,
                    'refunded_at'         => now(),
                    'cancelled_at'        => now(),
                    'cancelled_by'        => Auth::id(),
                    'cancellation_reason' => $refundNotes ?? 'Refund diproses oleh admin.',
                    'updated_by'          => Auth::id(),
                ]);
            });
        } catch (\RuntimeException $e) {
            $lock->release();
            throw $e;
        } catch (\Exception $e) {
            $lock->release();
            throw $e;
        }

        $lock->release();
    }
}





