<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Domain\Auth\Models\User;
use App\Domain\Auth\Models\Role;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Domain\Auth\Services\PhoneOtpService;
use App\Helpers\NotificationHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use App\Domain\Settings\Models\Setting;

class AuthController extends Controller
{
    private function configureGoogle()
    {
        $clientId = Setting::getValue('google_client_id', env('GOOGLE_CLIENT_ID'));
        $clientSecret = Setting::getValue('google_client_secret', env('GOOGLE_CLIENT_SECRET'));
        $redirectUrl = Setting::getValue('google_redirect');
        if (empty($redirectUrl)) {
            $redirectUrl = route('auth.google.callback');
        }

        config([
            'services.google.client_id' => $clientId,
            'services.google.client_secret' => $clientSecret,
            'services.google.redirect' => $redirectUrl,
        ]);
    }

    public function redirectToGoogle()
    {
        $googleActive = Setting::getValue('google_auth_active', '0');
        if ($googleActive !== '1') {
            return redirect()->route('login')->with('error', 'Login Google tidak diaktifkan.');
        }

        $this->configureGoogle();

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        $googleActive = Setting::getValue('google_auth_active', '0');
        if ($googleActive !== '1') {
            return redirect()->route('login')->with('error', 'Login Google tidak diaktifkan.');
        }

        $this->configureGoogle();

        try {
            $googleUser = Socialite::driver('google')->user();
            $googleId = $googleUser->getId();

            $user = null;
            if (!empty($googleId)) {
                $user = User::withTrashed()->where('google_id', $googleId)->first();
            }

            if (!$user) {
                $user = User::withTrashed()->where('email', $googleUser->getEmail())->first();
            }

            if ($user && $user->trashed()) {
                $user->restore();
            }

            if (!$user) {
                $userRole = Role::where('name', 'pendaki')->first();
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleId,
                    'password' => Hash::make(Str::random(24)),
                    'phone' => '-',
                    'role_id' => $userRole->id,
                    'is_active' => true,
                ]);
            }

            if ($user && empty($user->google_id) && !empty($googleId)) {
                $user->update(['google_id' => $googleId]);
            }

            if (!$user->is_active) {
                return redirect()->route('login')->with('error', 'Akun Anda sedang nonaktif. Silakan hubungi admin.');
            }
            
            Auth::login($user);
            
            // Log access activity via Google
            activity('login')
                ->causedBy($user)
                ->withProperties([
                    'ip' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'method' => 'google'
                ])
                ->log('Pengguna ' . $user->name . ' (' . $user->email . ') berhasil login via Google.');
            
            return redirect()->intended(route('user.index'));
            
        } catch (\Exception $e) {
            return redirect()->route('login')->with('error', 'Gagal masuk menggunakan akun Google: ' . $e->getMessage());
        }
    }
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        // Validation already handled by LoginRequest
        $credentials = $request->only(['email', 'password']);

        $user = User::findByLoginIdentifier($credentials['email']);
        $passwordMatches = $user && Hash::check($credentials['password'], $user->password);

        if ($user && !$user->is_active) {
            return back()->withErrors([
                'email' => 'Akun Anda sedang nonaktif. Silakan hubungi admin.',
            ])->onlyInput('email');
        }

        if ($user && $passwordMatches && $user->is_active) {
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            $user = Auth::user();

            // Log access activity
            activity('login')
                ->causedBy($user)
                ->withProperties([
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent()
                ])
                ->log('Pengguna ' . $user->name . ' (' . $user->email . ') berhasil login.');

            $targetUrl = route('user.index');
            if ($user->hasRole('super_admin')) {
                $targetUrl = route('admin.dashboard');
            } elseif ($user->hasRole('admin_basecamp')) {
                $targetUrl = route('basecamp.dashboard');
            }

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Login berhasil!',
                    'redirect_url' => $targetUrl,
                ]);
            }

            return redirect()->intended($targetUrl);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password yang Anda masukkan salah.',
            ], 422);
        }

        return back()->withErrors([
            'email' => 'Email atau password yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request)
    {
        $userRole = Role::where('name', 'pendaki')->first();

        $referralCode = strtoupper('GEDE-' . Str::random(10));
        $referredById = null;

        if ($request->filled('referral_code')) {
            $referrer = User::where('referral_code', $request->referral_code)->first();
            if ($referrer) {
                $referredById = $referrer->id;
            }
        }

        $otpActive = Setting::getValue('otp_whatsapp_active', '0') === '1';
        $canSendWA = $otpActive && $request->phone;

        if ($canSendWA) {
            $tempData = [
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'role_id' => $userRole->id,
                'is_active' => true,
                'referral_code' => $referralCode,
                'referred_by_id' => $referredById,
            ];

            // Cache data for 60 minutes
            Cache::put('pending_register_' . $request->email, $tempData, now()->addMinutes(60));

            $otp = app(PhoneOtpService::class)->issue($request->email, $request->phone);
            
            // NotificationHelper needs a User model to get the phone number
            $dummyUser = new User(['phone' => $request->phone]);
            NotificationHelper::sendOTP($dummyUser, $otp);

            activity('register_pending')
                ->withProperties([
                    'email' => $request->email,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent()
                ])
                ->log('Pengguna baru (' . $request->email . ') memulai pendaftaran. OTP WhatsApp terkirim.');

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pendaftaran berhasil! Kode OTP telah dikirim ke WhatsApp Anda.',
                    'redirect_url' => route('verify.phone', ['email' => $request->email]),
                ]);
            }

            return redirect()->route('verify.phone', ['email' => $request->email])
                ->with('success', 'Pendaftaran berhasil! Kode OTP telah dikirim ke WhatsApp Anda.');
        }

        // If OTP is inactive, create user immediately
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'role_id' => $userRole->id,
            'is_active' => true,
            'referral_code' => $referralCode,
            'referred_by_id' => $referredById,
        ]);

        Auth::login($user);

        // Log registration & access activity
        activity('register')
            ->causedBy($user)
            ->withProperties([
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent()
            ])
            ->log('Pengguna baru ' . $user->name . ' (' . $user->email . ') berhasil mendaftar akun.');

        activity('login')
            ->causedBy($user)
            ->withProperties([
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent()
            ])
            ->log('Pengguna ' . $user->name . ' (' . $user->email . ') berhasil login otomatis setelah register.');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Pendaftaran akun berhasil!',
                'redirect_url' => route('user.index'),
            ]);
        }

        return redirect(route('user.index'));
    }

    public function showVerificationNotice()
    {
        return redirect()->route('home')->with('info', 'Silakan verifikasi email Anda terlebih dahulu.');
    }

    public function verifyEmail(Request $request, $id, $hash)
    {
        $user = User::findOrFail($id);

        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification())) && !$request->hasValidSignature()) {
            return redirect()->route('verification.notice')->with('error', 'Link verifikasi tidak valid.');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('user.index')->with('success', 'Email sudah terverifikasi.');
        }

        $user->markEmailAsVerified();

        activity('verify')
            ->causedBy($user)
            ->withProperties(['ip' => $request->ip()])
            ->log('Pengguna ' . $user->name . ' (' . $user->email . ') berhasil verifikasi email.');

        return redirect()->route('user.index')->with('success', 'Email berhasil diverifikasi!');
    }

    public function resendVerification(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('user.index')->with('success', 'Email sudah terverifikasi.');
        }

        $user->sendEmailVerificationNotification();

        return back()->with('success', 'Link verifikasi telah dikirim ulang ke email Anda.');
    }

    public function showPhoneVerification(Request $request)
    {
        $email = $request->email;
        if (!$email) {
            return redirect()->route('register')->with('error', 'Email tidak ditemukan.');
        }

        $pending = Cache::get('pending_register_' . $email);
        $user = User::where('email', $email)->first();

        if (!$pending && !$user) {
            return redirect()->route('register')->with('error', 'Data pendaftaran tidak ditemukan atau sudah kedaluwarsa.');
        }

        if ($user && $user->phone_verified_at) {
            return redirect()->route('login')->with('success', 'Nomor WhatsApp sudah terverifikasi. Silakan masuk.');
        }

        return view('auth.verify-phone', compact('email'));
    }

    public function verifyPhone(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|string|size:6',
        ]);

        $attemptKey = 'otp-attempts:' . $request->email;
        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            app(PhoneOtpService::class)->clear($request->email);
            RateLimiter::clear($attemptKey);
            return back()->withErrors(['otp' => 'Terlalu banyak percobaan gagal. Silakan daftar ulang.'])->withInput();
        }

        $status = app(PhoneOtpService::class)->verify($request->email, $request->otp);

        if ($status === 'invalid') {
            RateLimiter::hit($attemptKey, 3600);
            return back()->withErrors(['otp' => 'Kode OTP tidak valid.'])->withInput();
        }

        if ($status === 'expired') {
            return back()->withErrors(['otp' => 'Kode OTP sudah kedaluwarsa. Silakan minta ulang.'])->withInput();
        }

        $pending = Cache::get('pending_register_' . $request->email);
        
        if ($pending) {
            $user = User::create($pending);
            Cache::forget('pending_register_' . $request->email);
            $user->phone_verified_at = now();
            $user->email_verified_at = now();
            $user->save();
        } else {
            $user = User::where('email', $request->email)->first();
            if (!$user) {
                return back()->withErrors(['otp' => 'Data pengguna tidak ditemukan. Silakan daftar ulang.'])->withInput();
            }
            $user->phone_verified_at = now();
            $user->save();
        }

        RateLimiter::clear($attemptKey);

        Auth::login($user);

        activity('verify')
            ->causedBy($user)
            ->withProperties(['ip' => $request->ip()])
            ->log('Pengguna ' . $user->name . ' (' . $user->email . ') berhasil verifikasi nomor WhatsApp.');

        return redirect()->route('user.index')->with('success', 'Nomor WhatsApp berhasil diverifikasi!');
    }

    public function resendPhoneOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $pending = Cache::get('pending_register_' . $request->email);
        $user = User::where('email', $request->email)->first();

        if (!$pending && !$user) {
            return redirect()->route('register')->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        if ($user && $user->phone_verified_at) {
            return redirect()->route('login')->with('success', 'Nomor WhatsApp sudah terverifikasi. Silakan masuk.');
        }

        $otpActive = Setting::getValue('otp_whatsapp_active', '0') === '1';
        if (!$otpActive && $user) {
            return redirect()->route('login')->with('success', 'Akun Anda sudah aktif. Silakan masuk.');
        }

        $key = 'otp-resend:' . $request->email;
        if (RateLimiter::tooManyAttempts($key, 1)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->withErrors(['otp' => "Silakan tunggu {$seconds} detik sebelum meminta ulang OTP."]);
        }
        RateLimiter::hit($key, 60);

        $phone = $pending ? $pending['phone'] : $user->phone;
        $otp = app(PhoneOtpService::class)->issue($request->email, $phone);

        $dummyUser = $user ?? new User(['phone' => $phone]);
        NotificationHelper::sendOTP($dummyUser, $otp);

        return back()->with('success', 'Kode OTP baru telah dikirim ke WhatsApp Anda.');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            $user = Auth::user();
            activity('logout')
                ->causedBy($user)
                ->withProperties([
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent()
                ])
                ->log('Pengguna ' . $user->name . ' (' . $user->email . ') berhasil logout.');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Berhasil keluar.',
                'redirect_url' => route('home'),
            ]);
        }

        return redirect('/');
    }
}





