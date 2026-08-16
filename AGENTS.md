# Session Summary

## Goal
Complete and refine the hiker mobile app workflow to match the web app's feature parity, then fix the web admin dashboard.

## Constraints & Preferences
- All data for hiker app comes from the existing Laravel web app API at `http://100.113.128.16:8000/api/v1`.
- Laravel backend is a DDD-structured marketplace for Gunung Gede trekking.
- Existing Flutter app uses Provider for state management and Hanken Grotesk typography, Google Fonts, `flutter_svg`, `image_picker`.
- Open-Meteo API (free, no key) used for weather via `WeatherService` on the backend.

## Progress
### Done (Session 14 — DOKU Sandbox & Production Readiness Fixes)
- **DOKU invoice unik per percobaan** (`DokuService::createCheckoutUrl(Booking, ?invoiceNumber)` + `DokuController::checkout`): DOKU menolak invoice duplikat (`INVOICE ALREADY USED`). Percobaan pertama pakai `booking_code`, retry pakai `booking_code-2`, `-3`, dst. `syncStatus` membaca `doku_invoice` dari `payment_details` (fallback `transaction_id` → `booking_code`).
- **Kredensial sandbox & production dipisah**: `DokuService` memilih `doku_sandbox_client_id`/`doku_sandbox_secret_key` atau `doku_production_client_id`/`doku_production_secret_key` sesuai `doku_is_production`, fallback ke `doku_client_id`/`doku_secret_key` (legacy). `isConfigured()` mengharuskan keduanya terisi.
- **Webhook signature multi-env**: `verifyWebhookSignature` meng-coba secret yang cocok dengan `Client-Id` header, fallback secret aktif. Webhook tetap 401 untuk signature invalid/absent.
- **`payment_due_date` dinamis** mengikuti `payment_deadline_hours` (sebelumnya hardcoded 60 menit); `expired_at` payment row pakai jam sama.
- **Guard status diseragamkan**: `DokuController::checkout` + `PaymentController::uploadProof` blokir payment `paid`/`success` (sebelumnya hanya `success`, tapi `finalizeSuccess` menulis `paid` → booking lunas bisa di-checkout ulang).
- **Webhook lookup retry invoice**: `DokuController::webhook` cocokkan `booking_code` dulu, lalu payment doku `transaction_id`/`doku_invoice` (suffix).
- **Admin settings DOKU**: panel `settings.blade.php` kini menampilkan URL webhook (`/payment/doku/webhook` + instruksi) + form kredensial Sandbox & Production terpisah + blok legacy.
- **Enkripsi secret DOKU**: `doku_secret_key`, `doku_sandbox_secret_key`, `doku_production_secret_key` masuk `Setting::encryptedKeys()`.
- **Settings prod**: `doku_sandbox_client_id`/`doku_sandbox_secret_key` = `BRN-0273-1785815523161`/`SK-Rpev2hGMxoJmETCjzQEo`, `doku_webhook_url` = `https://gedebooking.com/payment/doku/webhook`. `doku_is_production=0` (sandbox). Kredensial production **belum ada — wajib diisi user** sebelum beralih produksi.
- **Verified live**: 2 checkout URL sandbox berbeda diterima (invoice asli + suffix) — `INVOICE ALREADY USED` hilang; `isConfigured=1`; webhook `{}` → 401; login/home 200; `view:cache` OK.
- **Test pembayaran QRIS/DANA/BCA live (sandbox)**: `scratch/simulate_doku_payment.php` baru — membuat notifikasi webhook DOKU ber-tanda tangan HMAC valid utk metode tertentu lalu memanggil `DokuController::webhook` asli (verify signature → booking `lunas` → tiket semua member → BasecampRevenue → cashback reward). Diuji di server: QRIS `GGM-260804-DRR5ZX` → lunas + 6 tiket + revenue; DANA `GGM-TST-DANA-ZECR` & BCA `GGM-TST-BCA-PWHW` → lunas + tiket + revenue. Semua HTTP 200.
- **`DokuService::createCheckoutUrl(Booking, ?invoiceNumber, ?array $paymentMethodTypes)`**: opsi membatasi metode bayar di checkout DOKU (`payment_method_types`); null = semua metode.
- **Data test dibersihkan**: booking 298/299 + payment + tiket + revenue + cashback + notif dihapus (backup `backup_audit_doku_test_20260804*`); booking 296 `GGM-260804-DRR5ZX` kembali `pending` + payment 78 kembali `pending`/NULL; quota tidak berubah.
- **Deployed**: `DokuService.php` + `scratch/simulate_doku_payment.php` + `optimize:clear`.
- **Test baru `tests/Feature/DokuIntegrationTest.php`** (7 test, 19 assertions). **167 Laravel tests PASS (339 assertions)**.

### Done
- **Fixed admin dashboard** (`http://localhost:8000/admin/dashboard`): removed duplicate WhyUs method declarations in `AdminDashboardController.php`.
- **Added 8 new Laravel API endpoints** for hiker mobile app: reschedule, invoice, notifications (list/mark-read/unread-count), wishlists (list/toggle), weather.
- **Created 3 new Flutter screens**: `reschedule_screen`, `invoice_screen`, `notification_screen`.
- **Enhanced existing Flutter screens**: booking_detail_screen (review/reschedule/invoice/status navigation), dashboard_screen (full restructure: weather card, stats, active booking, history filters, 1-column trails, overflow-safe), basecamp_detail_screen (wishlist toggle), hiker_profile_screen (notification menu).
- **Added models**: `rescheduleStatus` to `BookingModel`.
- **Updated `api_service.dart`** with 8 new methods, stats getters, `_publicHeaders` for unauthenticated endpoints.
- **AdminDashboardController**: Removed duplicate WhyUs methods (2nd set at lines 1570-1622).
- **MainNavigationScreen**: Restructured tabs: Trails (Daftar Basecamp) → My Tickets → Dashboard → Notifications (replaced offline maps) → Profile.
- **MyTicketsScreen**: Redesigned as e-tiket list (no pricing/nominal, QR placeholder, status badges, navigates to BookingDetailScreen).
- **TicketDetailScreen**: Redesigned with e-tiket card format (decorative QR area via CustomPaint, dashed separator, 3-column info, no pricing).
- **PaymentScreen**: Now fetches booking data to show dynamic bank accounts (bank name, account number, account holder). Removed "Simulasi Pembayaran (Demo)" button.
- **FormPendaftaranScreen**: Complete rewrite matching web checkout flow — trail/jalur selection → basecamp filtered by trail → package → date + group size → leader data (name, phone, NIK, gender, address, emergency contacts) → real KTP image picker → notes → terms → submit. Removed hardcoded Google URL hero image (gradient + icons instead).
- **BookingDetailScreen**: Passes `bookingUuid` to PaymentScreen for dynamic bank account fetching.

### Done (cont.)
- **MainNavigationScreen**: Restructured tabs to Dashboard → Tiket Saya → Notifikasi → Profil. Removed OfflineMapsScreen. Added notification badge with unread count.
- **DashboardScreen**: Added "Menunggu Pembayaran" card for unpaid bookings (links to BookingDetailScreen for payment). Fixed "Booking Aktif" to only show confirmed bookings (not unpaid pending). Removed notification bell (now a tab). Fixed notification badge to use unread notification count from API.
- **BookingDetailScreen**: Removed pricing display ("Total Pembayaran" row) to match e-tiket no-money design.
- **TicketDetailScreen**: Decorative QR placeholder via CustomPaint (no packages). Dashed separator. 3-column compact info (Tanggal/Pendaki/Basecamp). No overflow.
- **HikerProfileScreen**: Expanded edit profile to match web app: biodata (name, phone, date_of_birth, gender chips, address), kontak darurat (name, phone, relation), preferensi notifikasi (in_app, email, whatsapp checkboxes), ubah password, info rekening. API backend updated to accept all fields.
- **ApiService `updateProfileExtended`**: Added fields: address, date_of_birth, gender, emergency_contacts, notification_prefs.
- **AuthController `updateProfile`**: API now accepts & stores: address, date_of_birth, gender, emergency_contacts, notification_prefs.
- **Complete UI redesign of all 15+ screens** to consistent basecamp_detail_screen pattern: white AppBar centered, white rounded cards with shadow, green section headers, Hanken Grotesk typography, `withValues(alpha:)`. Redesigned screens: LoginScreen (gradient hijau + white card), RegisterScreen, OnboardingScreen, DashboardScreen (white stats cards, green gradient active booking), MyTicketsScreen, TicketDetailScreen (CustomPaint QR), BookingDetailScreen (green gradient status, RefreshIndicator), PaymentScreen, InvoiceScreen, RescheduleScreen, HikerProfileScreen (new header card, stats badges, menu cards), NotificationScreen, StatusBookingScreen, TrailDetailScreen, PackageDetailScreen, ArticleDetailScreen.
- **E2E orange/amber sweep**: All `GedeTrekColors.warning` (`0xFFE9C46A`) replaced in 11 files with green/blue appropriately. Bottom nav `Color(0xFFE66A2C)` → `GedeTrekColors.primary`.
- **Review flow fixed**: API `BookingController@show` added `'review'` to `with()`; `BookingModel` added `review` field + `hasReview` getter; booking detail review button checks `!b.hasReview`.
- **Rebrand to "Gede Booking"**: "Gede Trek" → "Gede Booking" in 6 files. Fresh Nature palette: secondary `#0D9488` (teal replaces brown), container `#CCFBF1` (replaces peach), warning `#0EA5E9` (sky blue replaces amber).
- **Gradient + mountain imagery on auth screens**: `login_screen.dart`, `register_screen.dart`, `onboarding_screen.dart` — top-to-bottom green→teal gradient background, `Icons.terrain` decorative elements.
- **HikerProfileScreen rewritten** to match web `profile.blade.php`: inline form (no bottom sheet), 4 sections (Biodata Diri, Kontak Darurat, Preferensi Notifikasi, Ubah Password), stats/menus removed, email field added.
- **Facilities removed** from basecamp detail `_buildStatsGrid`.
- **Fixed bracket closures** in `login_screen.dart` and `register_screen.dart` (gradient edit introduced missing `)`).
- `flutter analyze` — **0 errors, 0 warnings**, 8 info (all pre-existing).

### Done (Session 2 - Web App Fixes)
- **CSS build fixed**: Removed corrupted Unicode/emoji characters from `resources/css/app.css` that caused Tailwind v4 `Missing opening {` error; `npm run build` succeeds (60 modules, 1.5s, 226 KB CSS + 120 KB JS)
- **Removed mobile detection redirects**: Deleted `isMobile()` + `renderMobileLanding()` from `HomeController.php` and `StaticPageController.php`; removed mobile redirect from `web.php`; deleted `public.landing` view
- **Reusable Page Header component**: Created `resources/views/components/page-header.blade.php` with `thin`, `title`, `subtitle`, `breadcrumbs`, `extra`, `stats` slots; migrated 12+ public views
- **FCM notification fix**: `NotificationObserver.php` — early return if Firebase credentials missing, changed `Log::error` to `Log::warning`
- **TicketController fix**: Returns 200 with `{ exists: false, message }` instead of 404 for unconfirmed bookings
- **RegisterRequest** (`app/Http/Requests/Auth/RegisterRequest.php`): relaxed name regex, password no longer requires symbols, phone `required`, added `referral_code` + `g-recaptcha-response` validation
- **Register view** (`resources/views/auth/register.blade.php`): added `referral_code` input with query pre-fill
- **AuthController (web)** (`app/Http/Controllers/Auth/AuthController.php`): auto-generates `referral_code` + saves `referred_by_id`
- **Api/AuthController** (`app/Http/Controllers/Api/AuthController.php`): same auto-generate + duplicate check
- **Referral route** (`routes/web.php`): added `GET /ref/{code}` → register with `referral_code` param
- **Referral code backfill**: All 17 users without referral_code now have unique GEDE-XXXXX codes
- **API verification**: Cashback (balance, reward, settings) and Referral (stats, share-url, settings) confirmed working via HTTP
- **Full E2E sweep**: 19 public pages tested, 57 controllers scanned (zero issues), PHP logs clean
- **Build verified**: `npm run build` succeeds

### Done (Session 3 - Production Hardening)
- **Fixed 13 Flutter errors**: BasecampModel getters (trailName, trailId), PackageModel typeLabel, TrailModel packages, FormPendaftaranScreen parameter, TrailDetailScreen import+snackbar, PoiExplorerScreen connected, dashboard_screen 50→0 errors
- **Fixed 16 backend issues**: bookingReassigned(), updatePassword(), OTP table, referral migration, cashback models, trail reports, type hint, cancel() fresh(), email_verified_at, ticket status, bank numbers, id_token required, downloadPdf null check, review status filter, Unsplash→Settings, register validation
- **Ran 3 migrations**: referral_fields, cashback_tables, trail_reports (duplicate deleted)

### Done (Session 4 - Hiker E2E & SQLite Fixes)
- **Full file audit**: Verified all 24 files claimed in AGENTS.md actually exist in `-backup` folder — BookingController `whereDate` + `with('review')` ✅, TicketController `exists:false` ✅, HomeController `isMobile` dihapus ✅, NotificationObserver Firebase guard ✅, CashbackController ✅, RegisterRequest referral ✅, all Flutter screens ✅, Fresh Nature theme ✅, all migrations ✅
- **Fixed 5x `where('date')` → `whereDate` in BasecampDashboardController** (line 62, 624, 1005, 1429, 1445) untuk SQLite test compatibility
- **Fixed 6x `where('date')` → `whereDate` in BookingController** via replaceAll
- **Fixed `PaymentController::simulate()`**: super_admin bypass untuk ownership check (line 208-211) + `show()` juga dapat bypass (line 109-112)
- **Fixed `PaymentController::simulate()`**: ticket `booking_member_id` NOT NULL constraint — reorder leader ticket creation before `create()`
- **Created `database/migrations/2026_07_29_000001_create_phone_otps_table.php`**: migrasi `phone_otps` yang sebelumnya tidak ada
- **Created `tests/Feature/HikerE2ETest.php`**: 35-assertion comprehensive E2E test — register → trails/basecamps → booking → upload proof → super_admin simulate → e-ticket → review → invoice → wishlist toggle → notifications → reschedule
- **Test results**: All **87 Laravel tests PASS** (234 assertions). Flutter `hiker_mobile_app`: **0 errors, 1 warning** (`unused_element_parameter`), 291 info

### In Progress
- (none)

### Blocked
- (none)

## Key Decisions
- All pricing removed from ticket screens (e-tiket format: no money shown).
- Basecamps grouped by trail on the booking form (matching web: package → basecamp → trail hierarchy).
- Member fields expanded to match web: gender (L/P chips), address, emergency contact (name/phone/relation).
- KTP upload uses real ImagePicker (camera/gallery) even though API doesn't accept file uploads yet.
- Group size input with +/- stepper; non-leader members sent as placeholders ("Anggota 2", etc.) matching web behavior.
- `_publicHeaders` added to ApiService for unauthenticated endpoints (basecamps, trails) — avoids 401 on public data.
- Dashboard layout order: Weather → Stats → Active Booking → Riwayat Pemesanan → Jalur Pendakian (1 kolom) → Artikel & Tips.
- Fresh Nature palette (Option A): primary `#012D1D`, secondary `#0D9488` (teal), container `#CCFBF1`, warning `#0EA5E9` (sky blue).
- Auth screens use green→teal gradient (`#012D1D`→`#0D9488` top→bottom) with white cards (`BorderRadius.circular(20)`, shadow `black 0.08`, blur `16`).

### Done (cont., Session 2)
- **Pengaturan page redesign menu-based**: `hiker_profile_screen.dart` rewritten as menu dashboard matching web sidebar: header card (avatar/name/email/badge), 4 stats cards (Total/Pending/Lunas/Selesai), 5 menu cards (Riwayat Booking → MyTicketsScreen, Profil Saya → EditProfileScreen, Wishlist → WishlistScreen, Notifikasi → NotificationScreen, Jelajahi Jalur → BasecampListScreen), logout button with confirmation dialog.
- **Created `edit_profile_screen.dart`**: Full inline form extracted from old hiker_profile_screen: 4 sections (Biodata Diri: name, phone, email(disabled), date picker DOB, gender L/P chips, address; Kontak Darurat: name/phone/relation; Preferensi Notifikasi: in-app/email/whatsapp checkboxes; Ubah Password: new + confirm), save calls `api.updateProfileExtended()`, success returns to previous screen.
- **Created `wishlist_screen.dart`**: Lists wishlist basecamps fetched from `api.fetchWishlists()`, each card shows image/location/name, taps navigate to `BasecampDetailScreen(slug:)`, empty state with icon and message, RefreshIndicator support.
- **Bracket closures fixed**: `login_screen.dart` + `register_screen.dart` — gradient edit introduced missing `)`
- **E2E scan cleaned**: hardcoded `gedetrek.com` URL → `ApiConfig.serverBaseUrl`; hardcoded status colors → `StatusFormatter.getStatusBgColor()`/`getStatusTextColor()`; all `Color(0xFF10B981)` → `GedeTrekColors.success`; all `Color(0xFFEF4444)` → `GedeTrekColors.error`
- **Notification tab added** as 5th bottom nav item with unread badge
- **Notification `onTap`**: marks individual read via `api.markNotificationRead(id)` + list refresh
- **MyTicketsScreen active tab**: includes `pending` + `menunggu_konfirmasi`
- **BookingModel.statusLabel**: added `checked_in` → "Check-in", `lunas` → "Lunas"
- **Review submit**: calls `_loadBooking()` after dialog pop
- **Reschedule pending banner**: yellow banner shown when `b.rescheduleStatus == 'pending'`
- **Progress stepper**: 5 steps (Booking → Pembayaran → Verifikasi → Check-in → Selesai)
- `flutter analyze`: 0 errors, 0 warnings, 8 info (all pre-existing)

## Next Steps
1. Add real file upload support for KTP/identity in the API (`POST /api/v1/bookings` → multipart).
2. Add Pending Payment tab/filter to BookingsScreen.
3. Create Payment Detail Bottom Sheet (proof image, confirm/reject buttons).
4. Remove unused `_showWishlistModal`, `_showGuidesModal` from `hiker_profile_screen.dart` (no longer applicable — file was rewritten as menu dashboard).

## Critical Context
- Flutter app connects to Laravel API at `http://100.113.128.16:8000/api/v1`.
- Admin dashboard route: `GET /admin/dashboard` handled by `AdminDashboardController::index()`.
- `NotAllowedException` on `POST /logout` — the web route expects `POST` but hiker app sends `POST`; login screen must check for 405 and call `logout()` API method instead.
- `flutter analyze`: 0 errors, 0 warnings, 8 info (all pre-existing).
- All trail cards use `trail['basecamps']` as list for basecamp count; if API returns a count integer, the `is List` check safeguards against crash.
- **Design pattern for all screens**: white `AppBar` with centered title (black87 w800 18), `preferredSize` bottom border line; white rounded cards (`borderRadius:12`–20) with subtle shadow (`Colors.black.withValues(alpha:0.04)`, `blurRadius:8`); green (GedeTrekColors.primary) accent for section headers (uppercase 11px bold), gradient bottom bars/buttons, and status indicators; `GoogleFonts.hankenGrotesk` for all text; `withValues(alpha:)` not `.withOpacity()`.
- *Critical* `resources/css/app.css`: sanitized of corrupted Unicode/emoji characters causing Tailwind v4 build failure.
- *Critical* `HomeController.php`/`StaticPageController.php`: `isMobile()` redirects removed, `public.landing` view deleted.
- *Critical* `NotificationObserver.php`: gracefully skips FCM when Firebase creds missing.

## Relevant Files
- `app/Http/Controllers/Api/BasecampDashboardController.php`: 5 `whereDate` fix
- `app/Http/Controllers/Api/BookingController.php`: 6 `whereDate` fix (replaceAll)
- `app/Http/Controllers/Api/PaymentController.php`: super_admin bypass, `booking_member_id` fix
- `database/migrations/2026_07_29_000001_create_phone_otps_table.php`: **NEW**
- `tests/Feature/HikerE2ETest.php`: **NEW** — E2E 13 steps, 35 assertions
- `app/Http/Controllers/Admin/AdminDashboardController.php`: Removed duplicate WhyUs methods.
- `app/Http/Controllers/Api/WeatherController.php`, `NotificationController.php`, `WishlistController.php` (new).
- `routes/api.php`: All 8 new routes added.
- `lib/services/api_service.dart`: 8 new methods, stats getters, public headers, 1199 lines.
- `lib/core/models/booking_model.dart`: Added `rescheduleStatus`, `review` field, `hasReview` getter.
- `lib/screens/form_pendaftaran_screen.dart`: Full rewrite with trail selection, group size, expanded member fields, real KTP picker.
- `lib/screens/payment_screen.dart`: Dynamic bank accounts, removed simulation.
- `lib/screens/ticket_detail_screen.dart`: E-tiket redesign with decorative QR CustomPaint.
- `lib/screens/my_tickets_screen.dart`: E-tiket list, no pricing.
- `lib/screens/booking_detail_screen.dart`: Passes `bookingUuid` to PaymentScreen, review button `!b.hasReview`.
- `lib/screens/dashboard_screen.dart`: Full restructure (weather, stats, 1-column trails, overflow-safe).
- `lib/screens/hiker_profile_screen.dart`: Rewritten inline form matching web profile.blade.php (4 sections, no bottom sheet).
- `lib/screens/login_screen.dart`, `register_screen.dart`, `onboarding_screen.dart`: Gradient backgrounds + mountain imagery.
- `lib/core/theme/gede_trek_colors.dart`: Fresh Nature palette (secondary teal `#0D9488`, warning sky blue `#0EA5E9`).
- `lib/core/utils/constants.dart`: `appName` → `'Gede Booking'`.
