<?php

namespace App\Http\Controllers\Api;

use App\Domain\Auth\Models\User;
use App\Domain\Settings\Models\Setting;
use App\Helpers\NotificationHelper;
use App\Notifications\ResetPasswordNotification;
use App\Rules\Recaptcha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class ForgotPasswordController extends ApiController
{
    public function forgotPassword(Request $request): JsonResponse
    {
        // No "exists" rule on email: never reveal whether an email is registered.
        $request->validate([
            'email' => 'required|email',
            'recaptcha_token' => ['nullable', new Recaptcha],
        ]);

        $rateKey = 'forgot-password:' . $request->email;
        if (RateLimiter::tooManyAttempts($rateKey, 3)) {
            $seconds = RateLimiter::availableIn($rateKey);
            return $this->errorResponse("Terlalu banyak permintaan. Coba lagi dalam {$seconds} detik.", 429);
        }

        $user = User::where('email', $request->email)->first();

        if ($user) {
            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $request->email],
                ['token' => Hash::make($otp), 'created_at' => now()]
            );

            $otpActive = Setting::getValue('otp_whatsapp_active', '0') === '1';

            if ($otpActive && $user->phone) {
                NotificationHelper::sendOTP($user, $otp, 'forgot');
            }

            try {
                $user->notify(new ResetPasswordNotification($otp, $request->email));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('ForgotPassword API email notify failed: ' . $e->getMessage());
            }
        }

        RateLimiter::hit($rateKey, 60);

        return $this->successResponse([
            'email' => $request->email,
        ], 'Jika email terdaftar, kode OTP akan dikirim ke WhatsApp dan email Anda.');
    }

    public function verifyResetOtp(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|string|size:6',
        ]);

        $attemptKey = 'otp-attempts:' . $request->email;
        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            RateLimiter::clear($attemptKey);
            return $this->errorResponse('Terlalu banyak percobaan gagal. Silakan minta ulang OTP.', 429);
        }

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();
        if (!$record || !Hash::check($request->otp, $record->token)) {
            RateLimiter::hit($attemptKey, 3600);
            return $this->errorResponse('Kode OTP tidak valid.', 422);
        }

        if (now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return $this->errorResponse('Kode OTP sudah kedaluwarsa. Silakan minta ulang.', 422);
        }

        $resetToken = bin2hex(random_bytes(32));

        DB::table('password_reset_tokens')->where('email', $request->email)->update([
            'token' => Hash::make($resetToken),
            'created_at' => now(),
        ]);

        RateLimiter::clear($attemptKey);

        return $this->successResponse([
            'reset_token' => $resetToken,
            'email' => $request->email,
        ], 'OTP valid. Silakan atur ulang kata sandi.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'reset_token' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
            'password_confirmation' => 'required|string',
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();
        if (!$record || !Hash::check($request->reset_token, $record->token)) {
            return $this->errorResponse('Token reset tidak valid atau sudah kedaluwarsa.', 422);
        }

        if (now()->diffInMinutes($record->created_at) > 30) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return $this->errorResponse('Token reset sudah kedaluwarsa. Silakan minta ulang.', 422);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return $this->errorResponse('Token reset tidak valid atau sudah kedaluwarsa.', 422);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return $this->successResponse(null, 'Kata sandi berhasil direset. Silakan masuk.');
    }

    public function resendResetOtp(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'recaptcha_token' => ['nullable', new Recaptcha],
        ]);

        $rateKey = 'resend-forgot-otp:' . $request->email;
        if (RateLimiter::tooManyAttempts($rateKey, 3)) {
            $seconds = RateLimiter::availableIn($rateKey);
            return $this->errorResponse("Terlalu banyak permintaan. Coba lagi dalam {$seconds} detik.", 429);
        }

        $user = User::where('email', $request->email)->first();

        if ($user) {
            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $request->email],
                ['token' => Hash::make($otp), 'created_at' => now()]
            );

            $otpActive = Setting::getValue('otp_whatsapp_active', '0') === '1';

            if ($otpActive && $user->phone) {
                NotificationHelper::sendOTP($user, $otp, 'forgot');
            }

            try {
                $user->notify(new ResetPasswordNotification($otp, $request->email));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('ForgotPassword API email notify failed: ' . $e->getMessage());
            }
        }

        RateLimiter::hit($rateKey, 60);

        return $this->successResponse([
            'email' => $request->email,
        ], 'Jika email terdaftar, kode OTP akan dikirim ulang ke WhatsApp dan email Anda.');
    }
}