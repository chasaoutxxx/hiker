# Web App Audit Checklist — Gede Booking

## Cara Pakai
1. Jalankan perintah di kolom "Cek" untuk tiap item
2. Centang jika OK, catat path:line jika bermasalah
3. Gunakan hasilnya sebagai action items

---

## 1. Route Integrity

| # | Item | Cek | Status |
|---|---|---|---|
| 1.1 | Semua controller class di `routes/web.php` ada filenya | `php -l routes/web.php` + cek tiap `use` statement | |
| 1.2 | Semua method controller yang dipanggil beneran ada | `grep -r "public function" app/Http/Controllers/` cross-check dgn route | |
| 1.3 | Ga ada route name duplicate | `php artisan route:list --name 2>/dev/null \| grep -v "^\s*$" \| awk '{print $2}' \| sort \| uniq -d` | |
| 1.4 | Route parameter `{id}` vs `{uuid}` konsisten (booking pake UUID) | `grep -n "\\{id\\}" routes/web.php` — pastikan cuma untuk non-booking | |
| 1.5 | Ga ada route pointing ke controller/method yang udah dihapus | `php artisan route:list 2>/dev/null \| head -50` | |

## 2. Controller Integrity

| # | Item | Cek | Status |
|---|---|---|---|
| 2.1 | Semua controller file pass PHP lint | `find app/Http/Controllers -name "*.php" -exec php -l {} \; 2>&1 \| grep -v "No syntax"` | |
| 2.2 | Ga ada orphaned controller (file ada tapi ga punya route) | `diff <(find app/Http/Controllers -name "*.php" -exec basename {} \; \| sed 's/\.php$//' \| sort) <(grep -roh 'Controllers\\\\[a-zA-Z]*' routes/web.php \| sort -u)` | |
| 2.3 | Ga ada method mati di controller (method ga dipanggil route manapun) | Per controller: `grep "public function" file.php \| grep -v "__construct"` vs `grep "method" routes/web.php` | |
| 2.4 | Constructor/ middleware declaration rapi | `grep -rn "__construct\|middleware(" app/Http/Controllers/` | |

## 3. View Integrity

| # | Item | Cek | Status |
|---|---|---|---|
| 3.1 | Semua `@include`指向 file beneran ada | `grep -rn "@include(" resources/views/ \| grep -v "\.$"` lalu cek path-nya | |
| 3.2 | Semua `@extends`指向 file beneran ada | `grep -rn "@extends(" resources/views/` lalu cek path-nya | |
| 3.3 | Semua view yang direturn controller beneran ada | `grep -rn "view(" app/Http/Controllers/ \| grep -v "\.json\|compact\|Api"` lalu cek file view-nya | |
| 3.4 | Ga ada orphaned view (file view ga dipanggil controller manapun) | `diff <(find resources/views -name "*.blade.php" \| sed 's|resources/views/||;s|\.blade\.php$||;s|/|.|g' \| sort) <(grep -roh "view('.*')" app/Http/Controllers/ \| sed "s/view('//;s/')$//" \| sort -u)` | |

## 4. Blade / Template Issues

| # | Item | Cek | Status |
|---|---|---|---|
| 4.1 | `@csrf` ada di semua form POST/PUT/DELETE | `grep -rn "<form" resources/views/` lalu pastikan ada @csrf | |
| 4.2 | Semua `route()` di form action terdaftar | `grep -rn "route(" resources/views/ \| grep "action\|href"` | |
| 4.3 | `asset()`指向 file beneran ada di public/ | `grep -rn "asset(" resources/views/ \| head -20` (spot check) | |
| 4.4 | Semua `@push('scripts')` punya `@stack('scripts')` di layout | Cek layout file | |
| 4.5 | Ga ada `{!! !!}` tanpa escaping (XSS risk) | `grep -rn "{!!" resources/views/` — pastikan bukan user input | |

## 5. Form / POST Routes Security

| # | Item | Cek | Status |
|---|---|---|---|
| 5.1 | Semua POST route pake `@csrf` atau `csrf_token()` | `grep -rn "method.*POST\|@method.*post" resources/views/` | |
| 5.2 | Ga ada route POST tanpa CSRF kecuali webhook | `grep "post(" routes/web.php \| grep -v "csrf\|webhook"` | |
| 5.3 | Form validation lengkap (required, type, max) | Spot check tiap `$request->validate([` di controller | |
| 5.4 | File upload validation pake `mimes:` atau `image` | `grep -rn "mimes:\|'image'\|->file(" app/Http/Controllers/` | |
| 5.5 | Ga ada request tanpa `$request->validate()` | `grep -rn "public function.*Request \$req" app/Http/Controllers/` lalu cek ada validate() | |

## 6. Security Headers & Middleware

| # | Item | Cek | Status |
|---|---|---|---|
| 6.1 | SecurityHeadersMiddleware aktif di web group | Cek `bootstrap/app.php` | |
| 6.2 | `verify_csrf_token` exception cuma untuk webhook | Cek `app/Http/Middleware/VerifyCsrfToken.php` | |
| 6.3 | Admin routes pake `admin.ip` middleware | Cek route group di web.php | |
| 6.4 | Role middleware (@super_admin, @admin_basecamp) sesuai | Cek route groups di web.php | |

## 7. Database / Model

| # | Item | Cek | Status |
|---|---|---|---|
| 7.1 | Semua model punya `$fillable` atau `$guarded` | `grep -l "class.*extends Model" app/Domain/*/Models/*.php \| xargs grep -L "fillable\|guarded"` | |
| 7.2 | Migration urut (ga ada duplicate timestamp) | `ls database/migrations/ \| cut -d_ -f1 \| sort \| uniq -d` | |
| 7.3 | SoftDeletes di model yang perlu | `grep -rn "SoftDeletes" app/Domain/` | |

## 8. Asset & Build

| # | Item | Cek | Status |
|---|---|---|---|
| 8.1 | favicon.ico ada | `Test-Path public/favicon.ico` | |
| 8.2 | manifest.json ada | `Test-Path public/manifest.json` (jika PWA) | |
| 8.3 | robots.txt bener (disallow /admin/, /dashboard/) | Cek `/robots.txt` | |
| 8.4 | Semua CSS/JS di mix manifest ada | `mix-manifest.json` vs `public/` | |

## 9. Config

| # | Item | Cek | Status |
|---|---|---|---|
| 9.1 | `APP_DEBUG=false` di production | Cek `.env` | |
| 9.2 | `APP_ENV=production` di production | Cek `.env` | |
| 9.3 | `SESSION_DRIVER=database` atau redis (bukan file) | Cek `config/session.php` | |
| 9.4 | `SESSION_SECURE_COOKIE=true` di production | Cek `config/session.php` | |
| 9.5 | `SESSION_HTTP_ONLY=true` | Cek `config/session.php` | |
| 9.6 | `SESSION_SAME_SITE=lax` atau `strict` | Cek `config/session.php` | |
| 9.7 | `CORS.allowed_origins` terbatas | Cek `config/cors.php` | |
| 9.8 | Swagger `'docs'` middleware pake `['auth']` | Cek `config/l5-swagger.php` | |

## 10. Error Handling

| # | Item | Cek | Status |
|---|---|---|---|
| 10.1 | Custom error views ada (403, 404, 500) | `ls resources/views/errors/` | |
| 10.2 | Exception handler ngasih JSON untuk API | Cek `bootstrap/app.php` → `shouldRenderJsonWhen` | |
| 10.3 | Ga ada `dd()` atau `dump()` di production code | `grep -rn "dd(\|dump(" app/ --include="*.php" \| grep -v "tests/"` | |

## 11. Functionality Spot Check (Manual)

| # | Item | Cara Cek | Status |
|---|---|---|---|
| 11.1 | Home page load | Buka `/` | |
| 11.2 | Login flow | Buka `/login`, submit form | |
| 11.3 | Register flow | Buka `/register`, submit form | |
| 11.4 | Forgot password | Buka `/forgot-password`, submit form | |
| 11.5 | Basecamp list | Buka `/basecamps` | |
| 11.6 | Basecamp detail | Buka `/basecamp/{slug}` | |
| 11.7 | Booking checkout | Buka `/booking/checkout/{slug}` | |
| 11.8 | Payment page | Buka `/payment/{uuid}` | |
| 11.9 | User dashboard | Buka `/dashboard` setelah login | |
| 11.10 | Admin dashboard | Buka `/admin/dashboard` sebagai super_admin | |
| 11.11 | Admin basecamp CRUD | Buka `/admin/basecamps` | |
| 11.12 | Admin booking list | Buka `/admin/bookings` | |
| 11.13 | Admin settings | Buka `/admin/settings` | |
| 11.14 | Basecamp partner dashboard | Buka `/basecamp/dashboard` sebagai admin_basecamp | |
| 11.15 | API docs | Buka `/docs/documentation` (harus login) | |
