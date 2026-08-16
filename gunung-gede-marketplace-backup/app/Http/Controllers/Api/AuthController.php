<?php

namespace App\Http\Controllers\Api;

use App\Domain\Auth\Models\Role;
use App\Domain\Auth\Models\User;
use App\Domain\Auth\Services\PhoneOtpService;
use App\Domain\Settings\Models\AdminContact;
use App\Domain\Settings\Models\Setting;
use App\Helpers\NotificationHelper;
use App\Rules\Recaptcha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rules;
use OpenApi\Attributes as OA;

class AuthController extends ApiController
{
    #[OA\Post(
        path: '/api/v1/register',
        summary: 'Register a new user',
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'email', type: 'string', format: 'email'),
                new OA\Property(property: 'password', type: 'string', format: 'password'),
                new OA\Property(property: 'password_confirmation', type: 'string'),
                new OA\Property(property: 'phone', type: 'string'),
            ]),
        ),
        tags: ['Auth'],
        responses: [
            new OA\Response(response: 201, description: 'User registered successfully'),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function register(Request $request): JsonResponse
    {
        $key = 'register:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $seconds = RateLimiter::availableIn($key);
            return $this->errorResponse("Terlalu banyak percobaan registrasi. Coba lagi dalam {$seconds} detik", 429);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'phone' => ['required', 'string', 'max:20'],
            'referral_code' => ['nullable', 'string', 'max:32'],
            'recaptcha_token' => ['nullable', new Recaptcha],
        ]);

        RateLimiter::clear($key);

        $role = Role::where('name', 'pendaki')->first();

        $referredById = null;
        if (!empty($request->referral_code)) {
            $referrer = User::where('referral_code', strtoupper(trim($request->referral_code)))->first();
            if ($referrer) {
                $referredById = $referrer->id;
            }
        }

        $referralCode = strtoupper('GEDE-' . \Illuminate\Support\Str::random(5));
        while (\App\Domain\Auth\Models\User::where('referral_code', $referralCode)->exists()) {
        $referralCode = strtoupper('GEDE-' . \Illuminate\Support\Str::random(10));
        }

        $otpActive = Setting::getValue('otp_whatsapp_active', '0') === '1';

        if ($otpActive && $validated['phone']) {
            $tempData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'phone' => $validated['phone'],
                'role_id' => $role->id,
                'is_active' => true,
                'notif_email' => true,
                'referral_code' => $referralCode,
                'referred_by_id' => $referredById,
            ];

            Cache::put('pending_register_' . $validated['email'], $tempData, now()->addMinutes(60));

            $otp = app(PhoneOtpService::class)->issue($validated['email'], $validated['phone']);
            
            $dummyUser = new User(['phone' => $validated['phone']]);
            NotificationHelper::sendOTP($dummyUser, $otp);

            return $this->successResponse([
                'requires_otp' => true,
                'email' => $validated['email'],
            ], 'OTP sent to WhatsApp. Please verify your phone.', 201);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'],
            'role_id' => $role->id,
            'is_active' => true,
            'notif_email' => true,
            'referral_code' => $referralCode,
            'referred_by_id' => $referredById,
        ]);

        $token = $user->createToken('api-token')->plainTextToken;

        return $this->successResponse([
            'user' => $user,
            'token' => $token,
        ], 'Registration successful', 201);
    }

    #[OA\Post(
        path: '/api/v1/login',
        summary: 'Login user',
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email'),
                new OA\Property(property: 'password', type: 'string', format: 'password'),
            ]),
        ),
        tags: ['Auth'],
        responses: [
            new OA\Response(response: 200, description: 'Login successful'),
            new OA\Response(response: 401, description: 'Invalid credentials'),
        ],
    )]
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'recaptcha_token' => ['nullable', new Recaptcha],
        ]);

        $key = 'login:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return $this->errorResponse("Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik", 429);
        }

        $user = User::findByLoginIdentifier($validated['email']);

        $passwordMatches = $user && Hash::check($validated['password'], $user->password);

        if (!$user || !$passwordMatches) {
            RateLimiter::hit($key, 60);
            return $this->errorResponse('Invalid credentials', 401);
        }

        if (!$user->is_active) {
            RateLimiter::hit($key, 60);
            return $this->errorResponse('Akun Anda sedang nonaktif. Silakan hubungi admin.', 403);
        }

        RateLimiter::clear($key);

        $token = $user->createToken('api-token')->plainTextToken;
        $user->load('role');

        return $this->successResponse([
            'user' => $user,
            'token' => $token,
        ], 'Login successful');
    }

    #[OA\Post(
        path: '/api/v1/logout',
        summary: 'Logout user',
        security: [['bearerAuth' => []]],
        tags: ['Auth'],
        responses: [
            new OA\Response(response: 200, description: 'Logged out successfully'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ],
    )]
    public function verifyPhone(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|string|size:6',
        ]);

        $attemptKey = 'otp-attempts:' . $request->email;
        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            app(PhoneOtpService::class)->clear($request->email);
            RateLimiter::clear($attemptKey);
            return $this->errorResponse('Terlalu banyak percobaan gagal. Silakan daftar ulang.', 429);
        }

        $status = app(PhoneOtpService::class)->verify($request->email, $request->otp);

        if ($status === 'invalid') {
            RateLimiter::hit($attemptKey, 3600);
            return $this->errorResponse('Kode OTP tidak valid.', 422);
        }

        if ($status === 'expired') {
            return $this->errorResponse('Kode OTP sudah kedaluwarsa. Silakan minta ulang.', 422);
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
                return $this->errorResponse('Data pengguna tidak ditemukan. Silakan daftar ulang.', 404);
            }
            $user->phone_verified_at = now();
            $user->save();
        }

        RateLimiter::clear($attemptKey);

        $token = $user->createToken('api-token')->plainTextToken;

        return $this->successResponse([
            'user' => $user,
            'token' => $token,
        ], 'Phone verified successfully');
    }

    public function resendPhoneOtp(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $pending = Cache::get('pending_register_' . $request->email);
        $user = User::where('email', $request->email)->first();

        if (!$pending && !$user) {
            return $this->errorResponse('Data pendaftaran tidak ditemukan.', 404);
        }

        if ($user && $user->phone_verified_at) {
            return $this->successResponse(null, 'Phone already verified.');
        }

        $otpActive = Setting::getValue('otp_whatsapp_active', '0') === '1';
        if (!$otpActive && $user) {
            return $this->errorResponse('OTP tidak aktif saat ini.', 403);
        }

        $key = 'otp-resend:' . $request->email;
        if (RateLimiter::tooManyAttempts($key, 1)) {
            $seconds = RateLimiter::availableIn($key);
            return $this->errorResponse("Silakan tunggu {$seconds} detik sebelum meminta ulang OTP.", 429);
        }
        RateLimiter::hit($key, 60);

        $phone = $pending ? $pending['phone'] : $user->phone;
        $otp = app(PhoneOtpService::class)->issue($request->email, $phone);

        $dummyUser = $user ?? new User(['phone' => $phone]);
        NotificationHelper::sendOTP($dummyUser, $otp);

        return $this->successResponse(null, 'Kode OTP baru telah dikirim ke WhatsApp Anda.');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, 'Logged out successfully');
    }

    #[OA\Get(
        path: '/api/v1/profile',
        summary: 'Get authenticated user profile',
        security: [['bearerAuth' => []]],
        tags: ['Auth'],
        responses: [
            new OA\Response(response: 200, description: 'Profile data'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ],
    )]
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load('role')->toArray();
        $user['settings'] = [
            'show_section_merchandise' => \App\Domain\Settings\Models\Setting::getValue('show_section_merchandise', '1'),
        ];
        return $this->successResponse($user, 'Profile retrieved');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'instagram' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'bank_account' => 'nullable|string|max:50',
            'bank_holder' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:8|confirmed',
            'address' => 'nullable|string|max:500',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|in:male,female,L,P',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'emergency_contact_relation' => 'nullable|string|max:100',
            'notif_in_app' => 'nullable|boolean',
            'notif_email' => 'nullable|boolean',
            'notif_whatsapp' => 'nullable|boolean',
        ]);

        if ($request->filled('password')) {
            if (!\Illuminate\Support\Facades\Hash::check($request->current_password, $user->password)) {
                return $this->errorResponse('Password saat ini salah.', 403);
            }
        }

        $data = [];
        if ($request->has('name')) $data['name'] = $request->name;
        if ($request->has('phone')) $data['phone'] = $request->phone;
        if ($request->has('instagram')) $data['instagram'] = $request->instagram;
        if ($request->has('bank_name')) $data['bank_name'] = $request->bank_name;
        if ($request->has('bank_account')) $data['bank_account'] = $request->bank_account;
        if ($request->has('bank_holder')) $data['bank_holder'] = $request->bank_holder;
        if ($request->filled('password')) $data['password'] = \Illuminate\Support\Facades\Hash::make($request->password);
        if ($request->has('address')) $data['address'] = $request->address;
        if ($request->has('date_of_birth')) $data['date_of_birth'] = $request->date_of_birth;
        if ($request->has('gender')) {
            $gender = $request->gender;
            if ($gender === 'L') {
                $gender = 'male';
            } elseif ($gender === 'P') {
                $gender = 'female';
            }
            $data['gender'] = $gender;
        }
        if ($request->has('emergency_contact_name')) $data['emergency_contact_name'] = $request->emergency_contact_name;
        if ($request->has('emergency_contact_phone')) $data['emergency_contact_phone'] = $request->emergency_contact_phone;
        if ($request->has('emergency_contact_relation')) $data['emergency_contact_relation'] = $request->emergency_contact_relation;
        if ($request->has('notif_in_app')) $data['notif_in_app'] = $request->boolean('notif_in_app');
        if ($request->has('notif_email')) $data['notif_email'] = $request->boolean('notif_email');
        if ($request->has('notif_whatsapp')) $data['notif_whatsapp'] = $request->boolean('notif_whatsapp');

        $user->update($data);

        return $this->successResponse($user->load('role'), 'Profile updated successfully');
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (!\Illuminate\Support\Facades\Hash::check($validated['current_password'], $user->password)) {
            return $this->errorResponse('Password saat ini salah.', 403);
        }

        $user->update([
            'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
        ]);

        return $this->successResponse(null, 'Password berhasil diubah');
    }

    public function authSettings(): JsonResponse
    {
        $data = \Illuminate\Support\Facades\Cache::remember('api_auth_settings_v2', 600, function () {
            $googleActive = Setting::getValue('google_auth_active', '0') === '1';

            $formDocument = Setting::getValue('form_pendaki_pdf') ?? Setting::getValue('form_document_path');
            if ($formDocument) {
                $formDocument = asset('storage/' . $formDocument);
            }

            $cs = AdminContact::where('is_cs_online', true)->where('is_active', true)->first();
            $csWaNumber = null;
            if ($cs) {
                $csWaNumber = preg_replace('/[^0-9]/', '', $cs->value);
                if (str_starts_with($csWaNumber, '0')) $csWaNumber = '62' . substr($csWaNumber, 1);
            }
            if (!$csWaNumber) {
                $csWaNumber = Setting::getValue('cs_wa_number', '');
                if ($csWaNumber) {
                    $csWaNumber = preg_replace('/[^0-9]/', '', $csWaNumber);
                    if (str_starts_with($csWaNumber, '0')) $csWaNumber = '62' . substr($csWaNumber, 1);
                }
            }

            return [
                'google_auth_active' => $googleActive,
                'google_server_client_id' => Setting::getValue('google_client_id', ''),
                'booking_notice' => Setting::getValue('booking_notice', 'Pendaftaran online cukup diisi oleh Ketua Kelompok saja. Pengisian data/formulir detail untuk anggota kelompok lainnya dapat dilakukan secara langsung di basecamp saat kedatangan. Namun, seluruh anggota kelompok tetap wajib membawa dokumen fisik asli (KTP/KIA/Paspor) beserta Surat Keterangan Sehat asli dari dokter saat datang ke basecamp untuk proses pemeriksaan fisik dan check-in sebelum pendakian dimulai.'),
                'form_document_url' => $formDocument,
                'pusher_app_key' => Setting::getValue('pusher_app_key', ''),
                'pusher_app_cluster' => Setting::getValue('pusher_app_cluster', 'ap1'),
                'cs_wa_number' => $csWaNumber,
                'otp_whatsapp_active' => Setting::getValue('otp_whatsapp_active', '0') === '1',
            ];
        });

        return $this->successResponse($data, 'App settings retrieved');
    }

    public function googleLogin(Request $request): JsonResponse
    {
        $googleActive = \App\Domain\Settings\Models\Setting::getValue('google_auth_active', '0') === '1';
        if (!$googleActive) {
            return $this->errorResponse('Login Google sedang tidak diaktifkan.', 403);
        }

        $validated = $request->validate([
            'email'     => ['required', 'email'],
            'name'      => ['required', 'string', 'max:255'],
            'google_id' => ['nullable', 'string'],
            'id_token'  => ['required', 'string'],
        ]);

        // The id_token is mandatory: it is the only proof that the email/name
        // really came from Google. Without verification a client could log into
        // any existing account or create an arbitrary one.
        $client = new \GuzzleHttp\Client(['timeout' => 10]);
        try {
            $response = $client->get('https://oauth2.googleapis.com/tokeninfo', [
                'query' => ['id_token' => $validated['id_token']],
            ]);
            $payload = json_decode($response->getBody(), true);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('Google token verification failed for email: ' . ($validated['email'] ?? ''));
            return $this->errorResponse('Verifikasi token Google gagal. Silakan coba lagi.', 401);
        }

        // tokeninfo returns 200 with error body when the token is invalid.
        if (empty($payload['email']) || empty($payload['sub'])) {
            return $this->errorResponse('Token Google tidak valid atau sudah kedaluwarsa.', 401);
        }

        // Only ever trust the identity verified by Google.
        $verifiedEmail    = strtolower(trim($payload['email']));
        $verifiedName     = $payload['name'] ?? $payload['given_name'] ?? $validated['name'];
        $verifiedGoogleId = $payload['sub'];

        $allowedDomains = \App\Domain\Settings\Models\Setting::getValue('google_allowed_domains', '');
        if (!empty($allowedDomains)) {
            $domains = array_map('trim', explode(',', $allowedDomains));
            $emailDomain = substr($verifiedEmail, strpos($verifiedEmail, '@') + 1);
            if (!in_array($emailDomain, $domains)) {
                return $this->errorResponse('Domain email tidak diizinkan untuk login Google.', 403);
            }
        }

        $role = Role::where('name', 'pendaki')->first();

        try {
            // 1) Try to find by google_id first (most reliable)
            $user = null;
            if (!empty($verifiedGoogleId)) {
                $user = User::withTrashed()->where('google_id', $verifiedGoogleId)->first();
            }

            // 2) Try to find by email (case-insensitive)
            if (!$user) {
                $user = User::withTrashed()->whereRaw('LOWER(email) = ?', [$verifiedEmail])->first();
            }

            // 3) Create if not found — use firstOrCreate to be safe against race conditions
            if (!$user) {
                $user = User::firstOrCreate(
                    ['email' => $verifiedEmail],
                    [
                        'name'               => $verifiedName,
                        'password'           => Hash::make(\Illuminate\Support\Str::random(24)),
                        'role_id'            => $role?->id ?? 1,
                        'is_active'          => true,
                        'email_verified_at'  => now(),
                        'google_id'          => $verifiedGoogleId,
                    ]
                );
            }

            // If user was soft-deleted, restore them
            if ($user->trashed()) {
                $user->restore();
            }

            // 4) Update google_id if not yet linked
            if (!empty($verifiedGoogleId) && empty($user->google_id)) {
                $user->update(['google_id' => $verifiedGoogleId]);
            }

            // 5) Block inactive accounts
            if (!$user->is_active) {
                return $this->errorResponse('Akun Anda sedang nonaktif. Silakan hubungi admin.', 403);
            }

        } catch (\Illuminate\Database\QueryException $e) {
            // Handle race condition duplicate key gracefully
            if ($e->getCode() == 23000) {
                $user = User::withTrashed()->whereRaw('LOWER(email) = ?', [$verifiedEmail])->first();
                if (!$user) {
                    \Illuminate\Support\Facades\Log::error('Google login DB error: ' . $e->getMessage());
                    return $this->errorResponse('Terjadi kesalahan saat membuat akun. Silakan coba lagi.', 500);
                }
                if ($user->trashed()) {
                    $user->restore();
                }
            } else {
                \Illuminate\Support\Facades\Log::error('Google login DB error: ' . $e->getMessage());
                return $this->errorResponse('Terjadi kesalahan server. Silakan coba lagi.', 500);
            }
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return $this->successResponse([
            'user'  => $user->load('role'),
            'token' => $token,
        ], 'Google login successful');
    }
}


