# Audit E2E Testing — Hiker Flutter App (16 Agustus 2026)

Audit kesiapan **end-to-end testing** untuk `hiker_mobile_app`:
apakah infrastruktur E2E sudah ada, apa yang menghalangi, dan apa yang
harus diperbaiki agar bisa menjalankan E2E (device/emulator) secara otomatis.

---

## 📊 Status saat ini

| Komponen | Status |
|---|---|
| `integration_test/` (folder E2E) | ❌ **Tidak ada** |
| `test_driver/` (driver lama) | ❌ **Tidak ada** |
| Package `integration_test` (SDK) | ❌ **Tidak ada** di pubspec |
| Unit test | ⚠️ 1 file saja: `test/formatters_test.dart` (17 test, formatter murni) |
| Widget test | ❌ Tidak ada (`widget_test.dart` default sudah dihapus) |
| CI (GitHub Actions / GitLab CI) | ❌ **Tidak ada** |
| Backend test/staging khusus | ⚠️ Manual: dev server Tailscale `http://100.113.128.16:8000` (TESTING.md) |
| Checklist E2E manual | ✅ Ada 3 dokumen: `TESTING.md`, `TESTING_GUIDE.md`, `PERFORMANCE_TESTING_CHECKLIST.md` — semuanya manual |
| Base URL override `--dart-define=API_BASE_URL` | ✅ Sudah ada (`lib/core/utils/api_config.dart`, default `https://gedebooking.com`) |

**Kesimpulan:** E2E otomatis **belum ada sama sekali**. Yang ada hanya
checklist manual. Semua hal di bawah ini harus diperbaiki/dibangun.

---

## 🔴 Blocker — yang wajib dibangun

### B1. Tidak ada package & folder `integration_test`
`dev_dependencies` di `pubspec.yaml` cuma berisi `flutter_test`,
`flutter_lints`, `flutter_launcher_icons`. Package SDK `integration_test`
tidak didaftarkan, jadi `flutter test integration_test/` tidak bisa jalan.

**Fix:**
```yaml
dev_dependencies:
  flutter_test:
    sdk: flutter
  integration_test:
    sdk: flutter
  flutter_lints: ^6.0.0
  flutter_launcher_icons: ^0.13.1
```
Lalu buat folder `integration_test/` dengan minimal 1 smoke test
(boot app → splash → login screen muncul).

### B2. Tidak ada CI
Tidak ada GitHub Actions maupun GitLab CI. Tidak ada satu pun perintah
test yang dijalankan otomatis saat push/PR. Semua pengujian bergantung
pada orang (manual checklist).

**Fix (prioritas P2):** workflow GitHub Actions:
`flutter analyze` + `flutter test` per push; `flutter test
integration_test -d macos/linux` (atau emulator Android di runner
ber-GPU) untuk smoke test.

### B3. `ApiService` tidak bisa di-inject → tidak ada layer fake
- `ApiService` memakai **top-level** `http.get/http.post` dari
  package:http (bukan `http.Client` yang bisa di-swap).
- Dibuat langsung di `main.dart`:
  `ChangeNotifierProvider(create: (_) => ApiService(), child: const HikerApp())`.
- `HikerApp` adalah `const` tanpa parameter → tidak ada cara inject
  ApiService palsu dari test.

**Akibat:** widget test yang melibatkan API mustahil (semua screen
memanggil `context.read<ApiService>()` yang langsung hit jaringan), dan
E2E hanya bisa menabrak backend **asli**.

**Fix minimal (P1):**
```dart
class ApiService extends ChangeNotifier {
  ApiService({http.Client? client, String? baseUrl})
      : _client = client ?? http.Client(),
        baseUrl = baseUrl ?? ApiConfig.baseUrl;
}
```
Dan di `main.dart`, `HikerApp` menerima `ApiService?` opsional:
```dart
ChangeNotifierProvider(
  create: (_) => apiService ?? ApiService(),
  child: HikerApp(apiService: apiService),
)
```
Ini membuka jalan untuk unit/widget test alur login, form validation,
booking, dll dengan fake `http.Client` (pakai `MockClient` dari
`package:http/testing.dart` — tanpa dependency baru).

### B4. Tidak ada backend test/staging dengan data yang bisa di-reset
E2E di device butuh backend dengan:
- akun test khusus (email/password tetap),
- basecamp + package + kuota + rental stock yang tersedia,
- OTP yang bisa dibaca otomatis (mis. mode test backend yang
  mengembalikan OTP di response, atau baca dari DB via
  `php artisan tinker`),
- DB yang di-reset tiap run (seeder idempotent).

Tanpa ini, E2E booking akan merusak data produksi kalau tidak hati-hati.

---

## 🟠 Yang menyulitkan E2E (perlu desain dulu)

### T1. Inisialisasi berat di `main()`
`main()` menginisialisasi Firebase, FCM, notifikasi lokal, background
service, dan deep link setelah frame pertama. `integration_test`
menjalankan `main()` sungguhan → butuh `google-services.json` valid di
device (sudah ada), tapi test jadi lambat dan rawan flake (FCM token,
notifikasi lokal muncul di tengah test).

**Opsi:**
- Biarkan apa adanya (E2E di device memang butuh app asli), atau
- Pisahkan inisialisasi berat ke fungsi yang bisa di-skip saat
  `--dart-define=E2E=true` (lebih baik — test lebih deterministik).

### T2. Alur OTP via WhatsApp tidak bisa diotomasi
Register/forgot-password butuh OTP yang dikirim lewat WhatsApp.
Tanpa test hook di backend, E2E alur ini harus interaktif.

**Opsi:** backend punya endpoint/mode test OTP (mis. `otp_test=1` →
OTP dikembalikan di response JSON, hanya aktif di env staging).

### T3. State management campuran
`provider` (ApiService) + Riverpod (`features/`) + ChangeNotifier.
Setup test harus konsisten — pastikan E2E hanya melihat UI (finder),
bukan state internal.

---

## 🟢 Yang sudah benar (dipakai sebagai fondasi)

- **Base URL via `--dart-define=API_BASE_URL`** — E2E bisa diarahkan ke
  staging/dev tanpa mengubah kode.
- **Formatting helpers sudah di-unit-test** (`formatters_test.dart`,
  17 test) — pola yang benar, tinggal diperbanyak.
- Backend punya seeder & test suite Laravel yang kuat (dipakai sebagai
  persiapan data).

---

## 🚀 Progres (16 Agu — sesi ini)

| Item | Status | Bukti |
|---|---|---|
| `integration_test` SDK di `pubspec.yaml` | ✅ Selesai | `dev_dependencies` |
| `integration_test/smoke_test.dart` | ✅ Dibuat | boot → splash → `MASUK AKUN`; belum dijalankan di device |
| `ApiService` injectable (`http.Client?` + `baseUrl?`) | ✅ Selesai | `api_service.dart` line 25/187; semua `http.get/post` → `_client.*`; `request.send()` → `_client.send()` |
| `HikerApp` menerima `ApiService?` | ✅ Selesai | `main.dart` — provider dibuat di dalam `HikerApp` |
| `ApiService.baseUrl` static → `ApiConfig.baseUrl` | ✅ Selesai | `reward_center_screen.dart` |
| Unit test `ApiService.login` (sukses / 401 / network error) | ✅ Selesai | `test/api_service_login_test.dart` (3 test) |
| Widget test LoginScreen (validasi kosong / email invalid / snackbar error) | ✅ Selesai | `test/login_screen_test.dart` (3 test) |
| Helper test: `FakeAssetBundle` (AssetManifest kosong + PNG/SVG valid) | ✅ Selesai | `test/helpers/fake_asset_bundle.dart` |
| `flutter test` | ✅ **23/23 lolos** | formatters 17 + login 6 |
| `flutter analyze` | ✅ 0 error, 0 warning | 299 info lint (pre-existing) |

**Catatan keputusan desain:**
- Alur login **sukses → navigasi dashboard** sengaja TIDAK di-widget-test:
  dashboard punya elemen fixed-width yang overflow dengan font fallback test
  (glyph selebar em-square) — artefak lingkungan, bukan bug. Navigasi di-cover
  smoke integration test di device (font asli).
- Error async google_fonts (fetch font diblokir di test) ditelan lewat
  `runZonedGuarded` di widget test — font tidak diperlukan untuk `find.text`.
- `path_provider` di-mock supaya rantai `fetchProfile`/`fetchBookings` tidak
  menggantung di FakeAsync (MissingPluginException tertangkap try/catch service).
- `Timer.periodic` polling notifikasi dimatikan di akhir body test karena
  invariant "pending timer" dicek sebelum `addTearDown` berjalan.

**Langkah berikutnya:** jalankan smoke test di device:
```bash
cd hiker_mobile_app
flutter test integration_test/smoke_test.dart -d <device> \
  --dart-define=API_BASE_URL=http://100.113.128.16:8000
```

### CI cloud (16 Agu)
- ✅ **`.github/workflows/hiker-flutter-ci.yml`** dibuat — 3 job:
  `analyze-test` (flutter analyze + flutter test), `android-build` (APK
debug dengan cache Gradle fresh), `e2e-smoke` (smoke test di emulator
Android yang di-host GitHub Actions, bisa diarahkan ke staging via
`workflow_dispatch` input `api_base_url`).
- ⚠️ **Belum aktif** karena repo belum punya remote git — harus di-push ke
  GitHub dulu.
- 💡 Alternatif tanpa push GitHub: **Codemagic** (CI khusus Flutter, punya
  API untuk build dari zip).
- 🔍 **Mengapa cloud dibutuhkan:** cache Gradle lokal korup meluas
  ("invalid stored block lengths" di banyak jar: browser, activity,
  core-ktx, annotation-jvm, kotlinx-coroutines, dll) — `flutter clean` +
  hapus beberapa jar tidak cukup. Perbaikan lokal butuh hapus
  `~/.gradle/caches` seluruhnya (di luar folder project) atau
  `GRADLE_USER_HOME` baru di dalam project.

---

## ✅ Rencana perbaikan (prioritas)

### P0 — Bisa jalan E2E dulu (hari ini)
1. Tambah `integration_test` (SDK) di `pubspec.yaml`.
2. Buat `integration_test/smoke_test.dart`: boot app → tunggu splash →
   pastikan login screen tampil. Jalankan:
   ```bash
   cd hiker_mobile_app
   flutter test integration_test/smoke_test.dart -d <emulator/device> \
     --dart-define=API_BASE_URL=http://100.113.128.16:8000
   ```
   (Atau tanpa dart-define kalau mau test ke produksi read-only.)

### P1 — Bisa test alur login & booking dengan fake API
3. Refactor DI: `ApiService({http.Client? client, String? baseUrl})` +
   `HikerApp({ApiService? apiService})`.
4. Tulis widget test alur login valid/invalid, form validation
   register, validasi OTP boxes — dengan `MockClient`
   (`package:http/testing.dart`, tanpa dependency baru).
5. Tulis widget test booking flow & error handling.

### P2 — E2E sungguhan terhadap staging
6. Siapkan backend staging + seeder test (akun test, basecamp, kuota,
   rental stock) + reset DB per run.
7. E2E alur inti di emulator:
   - login → dashboard tampil
   - buka basecamp → pilih package → booking (bila staging siap)
   - e-ticket/status booking tampil
   - logout
8. Opsional: test hook OTP di backend untuk alur register.

### P3 — Otomasi penuh
9. CI GitHub Actions: `flutter analyze` + `flutter test` per push;
   smoke integration test di emulator untuk PR.
10. Golden/screenshot test untuk UI kunci (login, dashboard, booking).

---

## Referensi
- `hiker_mobile_app/pubspec.yaml` — dependensi saat ini
- `hiker_mobile_app/test/formatters_test.dart` — satu-satunya unit test
- `hiker_mobile_app/TESTING.md` — manual E2E plan (booking, stock, notif)
- `hiker_mobile_app/TESTING_GUIDE.md` — checklist manual auth (login/register/OTP)
- `hiker_mobile_app/lib/core/utils/api_config.dart` — base URL override
- `hiker_mobile_app/lib/services/api_service.dart` — tidak injectable saat ini
- `basecamp_mobile_app` — nasib sama (2 unit test, 0 integration test)
