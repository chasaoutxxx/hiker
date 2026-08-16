<?php

namespace App\Http\Middleware;

use App\Domain\Settings\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PhoneVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $otpActive = Setting::getValue('otp_whatsapp_active', '0') === '1';
        if (!$otpActive) {
            return $next($request);
        }

        $user = $request->user();
        if ($user && !$user->phone_verified_at && $user->phone) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nomor WhatsApp belum diverifikasi. Silakan verifikasi terlebih dahulu.',
                    'requires_phone_verification' => true,
                ], 403);
            }

            return redirect()->route('verify.phone', ['email' => $user->email])
                ->with('warning', 'Silakan verifikasi nomor WhatsApp Anda terlebih dahulu.');
        }

        return $next($request);
    }
}
