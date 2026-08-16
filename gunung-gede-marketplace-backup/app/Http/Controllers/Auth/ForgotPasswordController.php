<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Domain\Auth\Models\User;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Domain\Settings\Models\Setting;
use App\Helpers\NotificationHelper;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class ForgotPasswordController extends Controller
{
    public function showForgotForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(ForgotPasswordRequest $request)
    {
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
                \Illuminate\Support\Facades\Log::warning('ForgotPassword email notify failed: ' . $e->getMessage());
            }
        }

        // Generic response: never reveal whether the email is registered.
        $msg = 'Jika email terdaftar, kode OTP akan dikirim ke WhatsApp dan email Anda.';

        return redirect()->route('password.reset', ['email' => $request->email])
            ->with('success', $msg);
    }

    public function showResetForm(Request $request)
    {
        return view('auth.reset-password', ['email' => $request->email]);
    }

    public function resetPassword(ResetPasswordRequest $request)
    {
        $attemptKey = 'otp-attempts:' . $request->email;
        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            RateLimiter::clear($attemptKey);
            return back()->withErrors(['otp' => 'Terlalu banyak percobaan gagal. Silakan minta ulang OTP.']);
        }

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();
        if (!$record || !Hash::check($request->otp, $record->token)) {
            RateLimiter::hit($attemptKey, 3600);
            return back()->withErrors(['otp' => 'Kode OTP tidak valid.']);
        }

        if (now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return back()->withErrors(['otp' => 'Kode OTP sudah kedaluwarsa. Silakan minta ulang.']);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return back()->withErrors(['otp' => 'Kode OTP tidak valid.']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();
        RateLimiter::clear($attemptKey);

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diatur ulang. Silakan masuk.');
    }
}




