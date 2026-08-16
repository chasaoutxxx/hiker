# GGM Basecamp Partner - Android Mobile App (Flutter)

Aplikasi mobile Android pendamping bagi Mitra Basecamp dan Admin untuk mengelola operasional harian pendakian Gunung Gede Pangrango.

## 📱 Fitur Utama
1. **Dashboard Ringkasan & Keuangan**: Statistik terperinci sisa kuota, jumlah rombongan hari ini, dan total laba bersih basecamp bulan ini.
2. **Scan Tiket QR & Check-in**: Scan instan QR code pendaki langsung menggunakan kamera smartphone.
3. **Manajemen Rental Gear**: Tambah/kurang sisa persediaan alat sewa (tenda, matras, sleeping bag) secara real-time.
4. **Batas Kuota Pintu Masuk**: Update kapasitas kuota harian pintu masuk.
5. **Kelola Paket**: Tambah paket layanan basecamp baru dan aktifkan/nonaktifkan paket.
6. **Edit Profil Basecamp**: Edit deskripsi, kontak WhatsApp, dan alamat basecamp dari HP.
7. **Mode Online & Offline**: Otomatis mendeteksi API Laravel backend lokal. Jika server mati/unreachable, aplikasi beralih ke simulasi *mock-data* lokal agar dapat didemokan tanpa setup server.

---

## 🚀 Cara Menjalankan Aplikasi
Pastikan Anda sudah menginstal [Flutter SDK](https://docs.flutter.dev/get-started/install) pada PC Anda.

### 1. Masuk ke Direktori Project
```bash
cd basecamp_mobile_app
```

### 2. Dapatkan Dependensi Flutter
```bash
flutter pub get
```

### 3. Jalankan Aplikasi
Hubungkan handphone Android fisik Anda dengan USB debugging aktif, atau aktifkan emulator Android, lalu jalankan:
```bash
flutter run
```

---

## ⚙️ Pengaturan Koneksi API Server
Koneksi API diatur di dalam file [api_service.dart](lib/services/api_service.dart):
*   Secara default, host diset ke `http://10.0.2.2:8000/api/v1` (IP khusus emulator Android untuk mengakses `localhost:8000` di komputer Anda).
*   Jika menggunakan handphone fisik, ganti `10.0.2.2` menjadi alamat IP local network komputer Anda (misalnya: `192.168.1.5`).
