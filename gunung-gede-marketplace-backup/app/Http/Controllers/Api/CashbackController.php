<?php

namespace App\Http\Controllers\Api;

use App\Domain\Cashback\Models\UserCashback;
use App\Domain\Cashback\Models\CashbackWithdrawal;
use App\Domain\Booking\Models\Booking;
use App\Domain\Settings\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashbackController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $active = Setting::getValue('cashback_active', '0') === '1';
        $percent = (float) Setting::getValue('cashback_percent', '2');
        $minWithdrawal = (int) Setting::getValue('min_cashback_withdrawal', '50000');

        $userId = $request->user()->id;
        $balance = $active ? UserCashback::availableBalance($userId) : 0;

        $history = UserCashback::where('user_id', $userId)
            ->latest()
            ->take(50)
            ->get()
            ->map(fn($c) => [
                'id' => $c->id,
                'amount' => $c->type === 'use' ? -abs($c->amount) : $c->amount,
                'type' => $c->type,
                'description' => $c->description,
                'expires_at' => $c->expires_at?->toIso8601String(),
                'created_at' => $c->created_at->toIso8601String(),
            ]);

        $withdrawals = CashbackWithdrawal::where('user_id', $userId)
            ->latest()
            ->take(20)
            ->get()
            ->map(fn($w) => [
                'id' => $w->id,
                'uuid' => $w->uuid,
                'amount' => (int) $w->amount,
                'bank_name' => $w->bank_name,
                'account_number' => $w->account_number,
                'account_name' => $w->account_name,
                'status' => $w->status,
                'rejection_reason' => $w->rejection_reason,
                'proof_of_transfer' => $w->proof_of_transfer ? asset('storage/' . $w->proof_of_transfer) : null,
                'created_at' => $w->created_at->toIso8601String(),
            ]);

        return $this->successResponse([
            'balance' => max(0, (int) $balance),
            'active' => $active,
            'percent' => $percent,
            'min_withdrawal' => $minWithdrawal,
            'history' => $history,
            'withdrawals' => $withdrawals,
        ]);
    }

    public function apply(Request $request): JsonResponse
    {
        $active = Setting::getValue('cashback_active', '0') === '1';
        if (!$active) {
            return $this->errorResponse('Fitur cashback sedang nonaktif', 400);
        }

        $validated = $request->validate([
            'booking_uuid' => 'required|string',
            'use_cashback' => 'required|boolean',
        ]);

        $booking = Booking::where('uuid', $validated['booking_uuid'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$booking) {
            return $this->errorResponse('Booking not found', 404);
        }

        if ($booking->status !== 'pending' && $booking->status !== 'menunggu_konfirmasi') {
            return $this->errorResponse('Cashback hanya bisa digunakan untuk booking yang belum lunas', 400);
        }

        // Always delete any existing 'use' record for this booking first, so toggling off/on is 100% reversible & non-locking!
        UserCashback::where('booking_id', $booking->id)
            ->where('type', 'use')
            ->delete();

        // Calculate user's current real-time available cashback balance
        $balance = UserCashback::availableBalance($request->user()->id);
        $balance = max(0, (int) $balance);

        if (!$validated['use_cashback'] || $balance <= 0) {
            $booking->update(['cashback_used' => 0]);
            return $this->successResponse([
                'cashback_used' => 0,
                'total_after_cashback' => (int) $booking->total_amount,
                'remaining_balance' => (int) $balance,
            ]);
        }

        $cashbackToUse = min((int) $balance, (int) $booking->total_amount);
        $newTotal = max(0, (int) $booking->total_amount - $cashbackToUse);

        $booking->update(['cashback_used' => $cashbackToUse]);

        UserCashback::create([
            'user_id' => $request->user()->id,
            'amount' => $cashbackToUse,
            'type' => 'use',
            'description' => "Digunakan untuk booking {$booking->booking_code}",
            'booking_id' => $booking->id,
        ]);

        return $this->successResponse([
            'cashback_used' => $cashbackToUse,
            'total_after_cashback' => $newTotal,
            'remaining_balance' => max(0, (int) $balance - $cashbackToUse),
        ]);
    }

    public function requestWithdrawalOtp(Request $request): JsonResponse
    {
        $active = Setting::getValue('cashback_active', '0') === '1';
        if (!$active) {
            return $this->errorResponse('Fitur cashback sedang nonaktif', 400);
        }

        $minWithdrawal = (int) Setting::getValue('min_cashback_withdrawal', '50000');

        $validated = $request->validate([
            'amount' => 'required|numeric|min:' . $minWithdrawal,
        ]);

        $user = $request->user();
        $balance = UserCashback::availableBalance($user->id);
        $balance = max(0, (int) $balance);
        $amountToWithdraw = (int) $validated['amount'];

        if ($amountToWithdraw > $balance) {
            return $this->errorResponse("Saldo cashback Anda (Rp " . number_format($balance, 0, ',', '.') . ") tidak mencukupi untuk pencairan Rp " . number_format($amountToWithdraw, 0, ',', '.'), 400);
        }

        // Generate 6-digit OTP & cache for 10 minutes
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        \Illuminate\Support\Facades\Cache::put("cashback_otp_{$user->id}", \Illuminate\Support\Facades\Hash::make($otp), 600);

        $otpActive = Setting::getValue('otp_whatsapp_active', '0') === '1';
        $via = 'email';

        if ($otpActive && $user->phone) {
            \App\Helpers\NotificationHelper::sendOTP($user, $otp, 'cashback_withdraw');
            $via = 'whatsapp';
        } else {
            try {
                $user->notify(new \App\Notifications\ResetPasswordNotification($otp, $user->email));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Api/Cashback email notify failed: ' . $e->getMessage());
            }
        }

        return $this->successResponse([
            'via' => $via,
            'expires_in_seconds' => 600,
        ], "Kode OTP pencairan telah dikirim ke {$via} Anda.");
    }

    public function withdraw(Request $request): JsonResponse
    {
        $active = Setting::getValue('cashback_active', '0') === '1';
        if (!$active) {
            return $this->errorResponse('Fitur cashback sedang nonaktif', 400);
        }

        $minWithdrawal = (int) Setting::getValue('min_cashback_withdrawal', '50000');

        $validated = $request->validate([
            'amount' => 'required|numeric|min:' . $minWithdrawal,
            'bank_name' => 'required|string|max:50',
            'account_number' => 'required|string|max:50',
            'account_name' => 'required|string|max:100',
            'otp' => 'required|string|size:6',
        ]);

        $userId = $request->user()->id;

        // Verify OTP from cache
        $cachedOtp = \Illuminate\Support\Facades\Cache::get("cashback_otp_{$userId}");
        if (!$cachedOtp || !\Illuminate\Support\Facades\Hash::check($validated['otp'], $cachedOtp)) {
            return $this->errorResponse('Kode OTP tidak valid atau sudah kedaluwarsa.', 422);
        }

        $balance = UserCashback::availableBalance($userId);
        $balance = max(0, (int) $balance);
        $amountToWithdraw = (int) $validated['amount'];

        if ($amountToWithdraw > $balance) {
            return $this->errorResponse("Saldo cashback Anda (Rp " . number_format($balance, 0, ',', '.') . ") tidak mencukupi untuk pencairan Rp " . number_format($amountToWithdraw, 0, ',', '.'), 400);
        }

        // Forget OTP cache after successful verification
        \Illuminate\Support\Facades\Cache::forget("cashback_otp_{$userId}");

        $withdrawal = CashbackWithdrawal::create([
            'user_id' => $userId,
            'amount' => $amountToWithdraw,
            'bank_name' => strtoupper($validated['bank_name']),
            'account_number' => $validated['account_number'],
            'account_name' => $validated['account_name'],
            'status' => 'pending',
        ]);

        // Record a pending withdrawal deduction in UserCashback so balance is locked while pending
        UserCashback::create([
            'user_id' => $userId,
            'amount' => $amountToWithdraw,
            'type' => 'use',
            'description' => "Pengajuan Pencairan ke {$validated['bank_name']} ({$validated['account_number']})",
        ]);

        return $this->successResponse([
            'withdrawal' => [
                'id' => $withdrawal->id,
                'uuid' => $withdrawal->uuid,
                'amount' => (int) $withdrawal->amount,
                'bank_name' => $withdrawal->bank_name,
                'account_number' => $withdrawal->account_number,
                'account_name' => $withdrawal->account_name,
                'status' => $withdrawal->status,
                'created_at' => $withdrawal->created_at->toIso8601String(),
            ],
            'remaining_balance' => max(0, $balance - $amountToWithdraw),
        ], 'Pengajuan pencairan cashback berhasil dikirim. Menunggu transfer dari admin.');
    }
}
