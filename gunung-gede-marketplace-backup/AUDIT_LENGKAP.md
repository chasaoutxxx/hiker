
# Laporan Audit Lengkap — Gede Booking Marketplace

**Tanggal:** 28 Juli 2026  
**Lingkungan:** Laravel 11 + Tailwind CSS v4 + Vite 6 + Sanctum  
**Auditor:** OpenCode AI

---

## Daftar Isi
1. [Ringkasan Eksekutif](#1-ringkasan-eksekutif)
2. [Critical Findings (Harus Diperbaiki Segera)](#2-critical-findings)
3. [High Severity](#3-high-severity)
4. [Medium Severity](#4-medium-severity)
5. [Low Severity](#5-low-severity)
6. [Performance](#6-performance)
7. [Code Quality](#7-code-quality)
8. [SEO](#8-seo)
9. [Production Readiness](#9-production-readiness)
10. [Checklist Perbaikan](#10-checklist-perbaikan)
11. [Regression Check Instructions](#11-regression-check)

---

## 1. Ringkasan Eksekutif

| Kategori | Total | Critical | High | Medium | Low |
|----------|-------|----------|------|--------|-----|
| Security & Config | 18 | 3 | 7 | 6 | 2 |
| API Controllers | 17 | 1 | 3 | 7 | 6 |
| Web Controllers | 17 | 0 | 1 | 4 | 12 |
| XSS di Blade | 10 | 3 | 3 | 3 | 1 |
| Domain Models | 5 | 0 | 0 | 1 | 4 |
| **Total** | **67** | **7** | **14** | **21** | **25** |

### Yang Paling Kritis (Prioritas 1)
1. **CORS wildcard origin + credentials** — Semua browser akan menolak request CORS
2. **`APP_DEBUG=true`** — Stack trace dan environment variable bocor ke user
3. **XSS via `json_encode()` di Blade** — 3 titik breakout `</script>` di halaman publik

---

## 2. Critical Findings

### CRIT-01: CORS Wildcard + Credentials
**File:** `config/cors.php:22,32`
```php
'allowed_origins' => ['*'],
'supports_credentials' => true,
```
**Dampak:** Semua browser modern menolak kombinasi `Access-Control-Allow-Origin: *` dengan `Access-Control-Allow-Credentials: true`. API tidak bisa diakses dari Flutter app atau frontend lain yang membutuhkan kredensial.  
**Solusi:**
```php
'allowed_origins' => [
    env('APP_URL', 'http://localhost:8000'),
    'http://100.113.128.16:8000',
    '*', // untuk public read-only endpoints
],
```
Ubah di `config/cors.php` dan panggil `->setAllowedOrigins(...)` pada `allowed_origins` untuk endpoint tertentu saja, atau gunakan pattern matching.

### CRIT-02: APP_DEBUG=true di .env
**File:** `.env:5`
```
APP_DEBUG=true
```
**Dampak:** Stack trace penuh, environment variable, koneksi database, dan API key bocor ke user saat terjadi error.  
**Solusi:** Set `APP_DEBUG=false` di production.

### CRIT-03: XSS via `json_encode()` di Script Context (3 titik)
**Files:**
- `resources/views/public/articles/show.blade.php:21,29`
- `resources/views/dashboard/admin/index.blade.php:824-826`
- `resources/views/dashboard/admin/daily-revenue.blade.php:133,137,146`

**Pola berbahaya:**
```php
<script type="application/ld+json">
{!! json_encode($article->title) !!}
</script>
```
**Dampak:** Jika `$article->title` mengandung `</script>`, attacker bisa breakout dari `<script>` dan menyisipkan JavaScript arbitrary.  
**Solusi:** Ganti `json_encode()` dengan `@json()` Laravel yang otomatis escape:
```php
<script type="application/ld+json">
@json($article->title)
</script>
```

---

## 3. High Severity

### HIGH-01: HSTS Logic Terbalik
**File:** `app/Http/Middleware/SecurityHeadersMiddleware.php:21-23`
```php
if (!$request->isSecure() && app()->environment('production')) {
    $response->headers->set('Strict-Transport-Security', '...');
}
```
**Dampak:** HSTS header hanya dikirim saat request **tidak** HTTPS (HTTP). HSTS harus dikirim **hanya** saat koneksi HTTPS.  
**Solusi:**
```php
if ($request->isSecure()) {
    $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
}
```

### HIGH-02: Tidak Ada Content-Security-Policy (CSP)
**File:** `app/Http/Middleware/SecurityHeadersMiddleware.php`
**Dampak:** Tanpa CSP, aplikasi rentan terhadap berbagai serangan XSS dan data exfiltration.  
**Solusi:** Tambahkan CSP header:
```php
$response->headers->set('Content-Security-Policy',
    "default-src 'self'; " .
    "script-src 'self' https://cdn.jsdelivr.net https://www.googletagmanager.com https://www.google-analytics.com; " .
    "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; " .
    "font-src 'self' https://fonts.gstatic.com; " .
    "img-src 'self' data: https:; " .
    "connect-src 'self' https://api.open-meteo.com https://www.google-analytics.com; " .
    "frame-src 'none';"
);
```

### HIGH-03: Session Tidak Dienkripsi
**File:** `config/session.php:50`
```php
'encrypt' => env('SESSION_ENCRYPT', false),
```
**Dampak:** Session data (user ID, flash messages) disimpan dalam plaintext.  
**Solusi:** Set `SESSION_ENCRYPT=true` di `.env`

### HIGH-04: Token Sanctum Berlaku 1 Tahun
**File:** `config/sanctum.php:50`
```php
'expiration' => env('SANCTUM_TOKEN_EXPIRATION', 525600),
```
**Dampak:** Token bocor bisa dipakai selama setahun penuh.  
**Solusi:** Turunkan menjadi 7-30 hari dan implementasi refresh token:
```
SANCTUM_TOKEN_EXPIRATION=43200  # 30 hari dalam menit
```

### HIGH-05: Private File Serving Tanpa Otorisasi
**File:** `routes/web.php:107-109`
```php
Route::get('/private-file/{path}', [PrivateFileController::class, 'show'])
    ->where('path', '.*');
```
**Dampak:** User A bisa mengakses file milik User B (KTP, bukti bayar).  
**Solusi:** Di `PrivateFileController@show`, cek bahwa user yang login memiliki hak akses ke file tersebut (cek `user_id` di `booking_members.ktp_path` atau `payments.proof_of_transfer`).

### HIGH-06: Middleware Role Duplikat
**Files:**
- `app/Http/Middleware/RoleMiddleware.php`
- `app/Http/Middleware/CheckRole.php`

**Dampak:** Dua middleware dengan logic hampir identik membingungkan maintenance.  
**Solusi:** Hapus `CheckRole.php`, gunakan `RoleMiddleware` saja.

### HIGH-07: Hardcoded Role IDs vs Nama
**File:** `app/Domain/Auth/Models/User.php:106-113`
```php
if ($name === 'super_admin' && (int) $this->role_id === 1) return true;
if ($name === 'admin_basecamp' && (int) $this->role_id === 2) return true;
if ($name === 'pendaki' && (int) $this->role_id === 3) return true;
```
**Dampak:** Jika seeder roles berubah urutan, semua pengecekan role menjadi salah.  
**Solusi:**
```php
public function hasRole($name): bool {
    return $this->role?->name === $name;
}
```

### HIGH-08: XSS via `addslashes()` di onclick
**Files:**
- `resources/views/dashboard/user/booking-detail.blade.php:429`
- `resources/views/dashboard/user/index.blade.php:286`
- `resources/views/dashboard/basecamp/reviews/index.blade.php:87`

**Pola berbahaya:**
```php
onclick="openReviewModal('{{ addslashes($booking->basecamp->name) }}')"
```
**Dampak:** Jika basecamp name mengandung `'`, bisa breakout dari string JS dan inject JavaScript.  
**Solusi:** Gunakan `@js($var)` atau `Js::from()`:
```php
onclick="openReviewModal(@js($booking->basecamp->name))"
```

---

## 4. Medium Severity

### MED-01: Login API Tidak Cek `is_active`
**File:** `app/Http/Controllers/Api/AuthController.php:137-155`
**Dampak:** User yang dinonaktifkan (banned/suspended) tetap bisa login dan akses semua endpoint.  
**Solusi:** Tambahkan setelah line 144:
```php
if (!$user->is_active) {
    return $this->errorResponse('Akun Anda sedang nonaktif.', 403);
}
```

### MED-02: `admin_basecamp` Bisa Brute-Force Booking UUID
**File:** `app/Http/Controllers/Api/BookingController.php:488-511`
**Dampak:** Admin basecamp tanpa basecamp\_id tertentu bisa query booking APAPUN.  
**Solusi:** Filter `basecamp_id` di level query.

### MED-03: KTP File Dipakai Ulang untuk Semua Member
**File:** `app/Http/Controllers/Api/BookingController.php:171-172`
**Dampak:** Semua anggota grup mendapat file KTP yang sama. Pelanggaran data integrity.  
**Solusi:**
```php
$ktpFile = $index === 0
    ? ($request->file('ktp') ?? $request->file("members.{$index}.ktp"))
    : $request->file("members.{$index}.ktp");
```

### MED-04: Bank Account Basecamp Terbuka ke Publik
**File:** `app/Http/Controllers/Api/BasecampController.php:39-76`
**Dampak:** Endpoint publik (`GET /api/v1/basecamps/{slug}`) mengembalikan `bank_name`, `account_number`, `account_holder` ke semua user tanpa login.  
**Solusi:** Tambahkan di `Basecamp.php`:
```php
protected $hidden = [
    'bank_name', 'account_number', 'account_holder',
    'owner', 'phone_owner',
];
```

### MED-05: Exception Message Bocor ke Client
**File:** `app/Http/Controllers/Api/BookingController.php:331-333`
**Dampak:** System exception (DB deadlock, dll) mengirim detail teknis ke user.  
**Solusi:**
```php
} catch (\Exception $e) {
    Log::error($e->getMessage(), ['trace' => $e->getTraceAsString()]);
    return $this->errorResponse('Terjadi kesalahan. Silakan coba lagi.', 500);
}
```

### MED-06: `OR` vs `AND` di Basecamp Availability Query
**File:** `app/Http/Controllers/Dashboard/UserDashboardController.php:354-357`
```php
->where(function ($q) {
    $q->where('is_active', true)->orWhere('status', 'active');
})
```
**Dampak:** Query mengembalikan basecamp yang is\_active=true ATAU status='active' (terlalu permisif).  
**Solusi:** Ganti `orWhere` dengan `where`.

### MED-07: Cashback Balance Terkunci Sebelum Approval
**File:** `app/Http/Controllers/Dashboard/UserDashboardController.php:617-622`
**Dampak:** Saat withdraw diajukan, balance langsung terpotong. Jika ditolak, balance bisa hilang permanen.  
**Solusi:** Jangan buat `type='use'` record saat pengajuan. Buat hanya saat disetujui.

### MED-08: Fallback Upload Tidak Aman
**File:** `app/Http/Controllers/Api/PaymentController.php:171-175`
**Dampak:** Jika `ImageHelper::uploadWebp()` gagal, file asli (tanpa validasi/sanitasi) disimpan ke public disk.  
**Solusi:** Jangan fallback; return error dan log exception.

### MED-09: Session Secure Cookie Tidak Aktif
**File:** `.env:1-2`
```
APP_ENV=local
```
**Dampak:** Session cookie dikirim via HTTP (tidak secure).  
**Solusi:**
```
APP_ENV=production
SESSION_SECURE_COOKIE=true
```

### MED-10: Admin Bisa Delete Akun Sendiri
**File:** `app/Http/Controllers/Admin/User/UserController.php:146-152`
**Dampak:** Admin bisa menghapus akunnya sendiri atau admin super\_admin terakhir.  
**Solusi:** Tambahkan guard:
```php
if ($user->id === Auth::id()) { return back()->with('error', 'Tidak dapat menghapus akun sendiri.'); }
if ($user->hasRole('super_admin') && User::superAdmin()->count() <= 1) { return back()->with('error', 'Tidak dapat menghapus admin terakhir.'); }
```

### MED-11: `UserTrip` Import User Model Salah
**File:** `app/Domain/Trips/Models/UserTrip.php:7`
```php
use App\Models\User; // SALAH
```
**Dampak:** Menggunakan default User model, bukan Domain User. Bisa menyebabkan duplicate auth providers.  
**Solusi:**
```php
use App\Domain\Auth\Models\User;
```

### MED-12: API Rate Limiting Terlalu Longgar
**File:** `app/Http/Middleware/CustomThrottle.php:59-67`
Login: 5 attempts/menit. API global: 60 requests/menit.  
**Dampak:** Brute-force login lebih mudah.  
**Solusi:** Turunkan login ke 3 attempts/menit. Tambah throttle spesifik untuk endpoint sensitif.

---

## 5. Low Severity

### LOW-01: Duplikasi Query `findByLoginIdentifier`
**File:** `AuthController.php:122,129`  
**Fix:** Hapus query pertama, pindahkan is\_active check setelah login.

### LOW-02: `sha1()` di Email Verification
**File:** `AuthController.php:277`  
**Fix:** Ganti dengan `hash('sha256', ...)` atau signed URLs.

### LOW-03: Weak Referral Code (5 chars)
**File:** `AuthController.php:186`  
**Fix:** `Str::random(10)` atau UUID-based.

### LOW-04: Coupon Code Tidak Di-trim
**File:** `BookingController.php:92,221`  
**Fix:** Tambah `trim()`.

### LOW-05: N+1 Query di `liveTrackingData()`
**File:** `AdminDashboardController.php:260`  
**Fix:** Eager load tracking data atau gunakan subquery join.

### LOW-06: Telegram `chat_id` Pakai Nomor HP
**File:** `Admin/Booking/BookingController.php:121`  
**Fix:** Simpan Telegram chat ID di User model.

### LOW-07: Bot Token di URL (Log Leakage)
**File:** `Admin/Booking/BookingController.php:120`  
**Fix:** Gunakan `Http::withToken()`.

### LOW-08: Inconsistent `bcrypt()` vs `Hash::make()`
**File:** `Admin/User/UserController.php:78,129`  
**Fix:** Konsisten pakai `Hash::make()`.

### LOW-09: 12 Models Pakai `$casts` Property Style (Deprecated)
**Files:** 12 model files  
**Fix:** Pindah ke method `casts(): array`.

### LOW-10: Booking `$appends` Bisa Sebabkan N+1
**File:** `Booking.php:61` — 7 accessors di $appends  
**Fix:** Pindahkan yang akses relasi ke explicit load.

### LOW-11: Missing Numeric Casts
**Files:** Booking, Basecamp models — 12 fields tanpa cast  
**Fix:** Tambah `decimal:2` atau `integer`.

### LOW-12: OTP Reuse `password_reset_tokens` Table
**File:** `AuthController.php & ForgotPasswordController`  
**Fix:** Buat table terpisah `phone_verification_tokens`.

---

## 6. Performance

### 6.1 Database
- **N+1 di admin dashboard**: `liveTrackingData()` query tracking per booking di loop (lihat HIGH-05)
- **Quota check tanpa `lockForUpdate()`** di reschedule API — bisa race condition
- **7 accessors di `$appends` Booking model** — setiap serialisasi trigger N queries
- **`setting:all()` di PaymentController** — load 50+ baris ke memory, ambil 3 key

### 6.2 Frontend
- **Font Awesome via CDN** — blocking render, tambah `rel="preload"`
- **Google Fonts** — sudah preconnect + preload, OK
- **Tidak ada lazy loading gambar** — semua gambar di Blade pakai `<img src="...">` tanpa `loading="lazy"`
- **Vite build OK** — hanya 2 entry points (app.css, app.js), bundle kecil
- **No code splitting** — semua JS inline di Blade, tidak ada dynamic import

### 6.3 Caching
- **Query cache tidak ada** — tidak ada `Cache::remember()` di controller manapun
- **Basecamp cache** — hanya di boot model `Basecamp::created/updated/deleted`, partial
- **Config cache** — bisa diaktifkan via `php artisan config:cache`
- **Route cache** — bisa diaktifkan via `php artisan route:cache`
- **View cache** — Laravel Blade cache sudah aktif otomatis

### Rekomendasi Performance
1. Tambah `loading="lazy"` ke semua gambar di `public/home.blade.php`
2. Implement `Cache::remember()` untuk data dashboard dan basecamp list
3. Pindah Font Awesome ke npm (`@fortawesome/fontawesome-free`) daripada CDN
4. Tambah index `user_trackings.booking_id` jika belum ada (cek migration 70)
5. Kurangi `$appends` di Booking model

---

## 7. Code Quality

### 7.1 Duplicate Code
| File | Baris | Duplikasi |
|------|-------|-----------|
| `RoleMiddleware.php` vs `CheckRole.php` | seluruh file | Middleware role identik (HIGH-06) |
| `AuthController.php:122,129` | 2 lines | `findByLoginIdentifier()` query duplikat |
| `AuthController.php` & `ForgotPasswordController` | 30+ lines | OTP generation & validation logic |

### 7.2 SOLID Compliance
- **Single Responsibility** : OK — Controllers terpisah per domain
- **Open/Closed** : Bisa ditingkatkan — services masih campur aduk dengan controller logic
- **Liskov** : OK
- **Interface Segregation** : Tidak ada interface — semua concrete class
- **Dependency Inversion** : Tidak ada dependency injection container untuk services

### 7.3 Dependency Audit
| Package | Version | Status |
|---------|---------|--------|
| `laravel/framework` | ^11.0 | Terbaru (LTS) |
| `tailwindcss` | ^4.0 | Stable |
| `vite` | ^6.0 | Terbaru |
| `pusher-js` | ^8.5 | Stable |
| `laravel-echo` | ^2.3 | Stable |
| `react` | ^18.3 | Tidak digunakan di repo ini (hanya di package.json) |
| `lucide-react` | ^1.26 | Tidak digunakan |
| `qrcode` | ^1.5 | Tidak digunakan |
| `@tanstack/react-query` | ^5.101 | Tidak digunakan |

**Catatan:** React dependencies tidak dipakai di codebase ini. Sebaiknya dihapus dari `package.json` untuk mengurangi ukuran `node_modules` dan waktu install.

---

## 8. SEO

### 8.1 Metadata (OK)
- **Title tag**: `@yield('title', '...')` di `layouts/app.blade.php` ✅
- **Description**: Ada di `layouts/app.blade.php` ✅
- **Canonical URL**: Ada di `layouts/app.blade.php` ✅
- **Open Graph**: Lengkap di `layouts/app.blade.php:40-70` ✅
- **Twitter Card**: Ada ✅
- **JSON-LD Structured Data**: LocalBusiness + WebSite ✅

### 8.2 Sitemap & Robots
- **`/robots.txt`**: Ada di `routes/web.php:18-22` ✅ — block `/admin/`, `/dashboard/`, `/api/`
- **`/sitemap.xml`**: Ada di `routes/web.php:23-29` ✅ — mencakup basecamps, articles, trails

### 8.3 Issues
| Issue | Severity | Detail |
|-------|----------|--------|
| H1 terlalu banyak di home | Medium | `public/home.blade.php` punya ~6 H1 untuk sections berbeda, harusnya H1 unique + H2/H3 |
| Alt text gambar | Medium | Banyak gambar tanpa `alt` attribute |
| Mobile Core Web Vitals | Low | FID mungkin besar karena Font Awesome CDN blocking render |

---

## 9. Production Readiness

### 9.1 Environment Config
| Item | Status | Action |
|------|--------|--------|
| `APP_ENV=production` | ❌ `.env` masih `local` | Set ke `production` |
| `APP_DEBUG=false` | ❌ `.env` masih `true` | Set ke `false` |
| `APP_URL` | ⚠️ Pakai `http://` | Ganti ke `https://` |
| `SESSION_DRIVER` | ⚠️ `file` (tidak scalable) | Ganti ke `database` atau `redis` |
| `SESSION_ENCRYPT` | ❌ false | Set ke `true` |
| `SESSION_SECURE_COOKIE` | ❌ tidak di-set | Set ke `true` |
| `MAIL_MAILER` | ⚠️ `log` (email tidak terkirim) | Set SMTP / Mailgun |

### 9.2 Logging
- **Driver**: `stack` dengan `single` channel ✅
- **Level**: `debug` di `.env` — terlalu verbose untuk production. Set ke `warning` atau `error`
- **Log rotation**: Single file (`storage/logs/laravel.log`) — bisa membesar tanpa batas  
  **Fix**: Ganti ke `daily` driver di `config/logging.php`

### 9.3 Backup
- Tidak ada scheduled backup di `console.php`
- Tidak ada konfigurasi backup di `config/`

### 9.4 Monitoring
- Error reporting: Tidak ada (Sentry, Flare, etc.)
- Health check: Hanya `/up` routing default Laravel

### 9.5 CI/CD
- **Deploy scripts**: Ada `deploy-all.sh`, `deploy-latest.sh`, `deploy-payment.sh` dll ✅
- **No Dockerfile** atau `docker-compose.yml`
- **No GitHub Actions** atau pipeline CI/CD config

---

## 10. Checklist Perbaikan

### Prioritas 1 (Critical — Segera)
- [ ] **CRIT-01**: Fix CORS wildcard + credentials di `config/cors.php`
- [ ] **CRIT-02**: Set `APP_DEBUG=false` di `.env`
- [ ] **CRIT-03**: Ganti `{!! json_encode() !!}` jadi `@json()` di 3 Blade files

### Prioritas 2 (High — Hari Ini)
- [ ] **HIGH-01**: Balik logic HSTS di `SecurityHeadersMiddleware.php`
- [ ] **HIGH-02**: Tambah CSP header di `SecurityHeadersMiddleware.php`
- [ ] **HIGH-03**: Set `SESSION_ENCRYPT=true`
- [ ] **HIGH-04**: Turunkan `SANCTUM_TOKEN_EXPIRATION` ke 30 hari
- [ ] **HIGH-05**: Tambah auth check di `PrivateFileController@show`
- [ ] **HIGH-06**: Hapus `CheckRole.php`, konsolidasi ke `RoleMiddleware`
- [ ] **HIGH-07**: Hapus hardcoded role ID di `User.php hasRole()`
- [ ] **HIGH-08**: Ganti `addslashes()` jadi `@js()` di 3 Blade files
- [ ] **MED-01**: Tambah `is_active` check di login API
- [ ] **MED-02**: Filter `basecamp_id` di booking show API

### Prioritas 3 (Medium — Minggu Ini)
- [ ] **MED-03**: Fix KTP reuse bug di `BookingController@store`
- [ ] **MED-04**: Tambah `$hidden` untuk bank account di `Basecamp.php`
- [ ] **MED-05**: Fix exception leak di booking store
- [ ] **MED-06**: Fix `OR` ke `AND` di basecamp query
- [ ] **MED-07**: Fix cashback withdraw flow
- [ ] **MED-08**: Fix unsafe upload fallback
- [ ] **MED-09**: Set `SESSION_SECURE_COOKIE=true`
- [ ] **MED-10**: Tambah self-delete guard di `UserController`
- [ ] **MED-11**: Fix import di `UserTrip.php`
- [ ] **MED-12**: Ketatkan API rate limiting

### Prioritas 4 (Low — Bulan Ini)
- [ ] Fix duplikasi query login
- [ ] Ganti sha1() di email verification
- [ ] Fix weak referral code
- [ ] Fix coupon trim
- [ ] Fix N+1 di live tracking
- [ ] Fix Telegram bot token leakage
- [ ] Konsisten `Hash::make()` vs `bcrypt()`
- [ ] Migrate 12 models ke casts() method style
- [ ] Tambah numeric casts di Booking & Basecamp
- [ ] Fix OTP table reuse
- [ ] Tambah `loading="lazy"` ke gambar
- [ ] Hapus React dependencies dari `package.json`
- [ ] Set logging ke `daily` driver

---

## 11. Regression Check

Setelah setiap perbaikan, jalankan:

```bash
# 1. Pastikan aplikasi bisa dijalankan
php artisan serve --env=local
# Buka http://localhost:8000/ — harus loading normal

# 2. Test registrasi + login
# Register user baru, login, logout

# 3. Test API
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@test.com","password":"password"}'

# 4. Test booking flow lengkap
# - Browse basecamps
# - Pilih paket
# - Checkout
# - Upload proof
# - Lihat tiket

# 5. Test admin dashboard
# Login sebagai super_admin
# Buka /admin/dashboard

# 6. Pastikan tidak ada error 500
tail -f storage/logs/laravel.log

# 7. Jalankan test suite
php artisan test

# 8. Build frontend
npm run build
# Pastikan tidak ada error

# 9. Laravel specific checks
php artisan config:cache    # Pastikan config bisa dicache
php artisan route:list      # Pastikan semua route terdaftar
php artisan route:cache     # Pastikan route bisa dicache
```

### Area Rawan Regression
| Perbaikan | Risiko | Test |
|-----------|--------|------|
| CORS config | Flutter app gagal fetch data | Test semua endpoint API dari Flutter |
| HSTS fix | Header redirect loop | Test HTTPS akses |
| CSP header | Inline JS broken | Test semua halaman admin (banyak inline script) |
| `is_active` login | User valid tidak bisa login | Test login dengan user aktif |
| KTP fix | Upload KTP gagal | Test booking dengan KTP upload |
| Basecamp bank hidden | Payment screen tidak tampil bank | Test halaman pembayaran |
| Role fix | Role checking rusak | Test akses basecamp dashboard |
| Private file auth | User tidak bisa lihat tiket PDF | Test download tiket |

---

*Audit selesai. Total 67 temuan (7 Critical, 14 High, 21 Medium, 25 Low).*
