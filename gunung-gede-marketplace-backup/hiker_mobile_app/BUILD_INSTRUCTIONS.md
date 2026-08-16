# 🛠️ Panduan Build Hiker Mobile App

## ⚠️ Masalah: PC Restart Saat Build

PC restart saat `flutter build apk` karena:
- Gradle menghabiskan RAM (bisa sampai 4-6 GB)
- CPU overload (build menggunakan semua core)
- Java processes spawn terlalu banyak

---

## ✅ Solusi 1: Build dengan Script Aman (RECOMMENDED)

```powershell
cd hiker_mobile_app
.\build_safe.ps1
```

Script ini akan:
- Set Java memory limit ke 512MB
- Set process priority ke "Below Normal"
- Monitor Java processes
- Build time: ~15 menit

---

## ✅ Solusi 2: Quick Build (Debug APK)

Untuk testing cepat tanpa optimization:

```powershell
cd hiker_mobile_app
.\build_quick.ps1
```

APK lebih besar (~60MB) tapi build lebih cepat (~5 menit) dan lebih aman.

---

## ✅ Solusi 3: Build via Android Studio

**Paling aman karena Android Studio manage memory lebih baik.**

### Langkah-langkah:

1. **Buka Android Studio**
   
2. **Open Project**: 
   - File → Open
   - Pilih folder: `hiker_mobile_app/android`

3. **Pastikan Gradle Sync Selesai**
   - Tunggu "Gradle sync" selesai (~2-3 menit)
   - Lihat progress di bottom status bar

4. **Build APK**:
   - Build → Flutter → Build APK
   - ATAU: Build → Build Bundle(s) / APK(s) → Build APK(s)

5. **Ambil APK**:
   - Setelah selesai, klik "locate" di notifikasi
   - Atau cek: `hiker_mobile_app/build/app/outputs/flutter-apk/app-release.apk`

---

## ⚙️ Memory Settings (sudah diterapkan)

File: `android/gradle.properties`

```properties
# ULTRA LOW-MEMORY BUILD
org.gradle.jvmargs=-Xmx768m -Xms256m
org.gradle.parallel=false
org.gradle.daemon=false
org.gradle.workers.max=1
kotlin.daemon.jvmargs=-Xmx384m
```

---

## 🔍 Troubleshooting

### Jika masih restart:

1. **Close semua aplikasi berat** (Chrome, VS Code, dll)
2. **Restart PC** lalu langsung build
3. **Monitor RAM usage**:
   ```powershell
   Get-Process java | Select-Object Id,WorkingSet64,CPU
   ```
4. **Upgrade RAM** jika memungkinkan (min 8GB recommended)

### Jika build gagal dengan error:

```powershell
# Clean dan coba lagi
flutter clean
flutter pub get
.\build_safe.ps1
```

### Jika Java OutOfMemory:

Edit `gradle.properties`, turunkan lagi memory:
```properties
org.gradle.jvmargs=-Xmx512m -Xms256m
```

---

## 📊 Build Time Comparison

| Method | Time | APK Size | Safety |
|--------|------|----------|--------|
| `flutter build apk --release` | 20+ min | ~25 MB | ❌ Restart PC |
| `build_safe.ps1` | ~15 min | ~25 MB | ✅ Safe |
| `build_quick.ps1` (debug) | ~5 min | ~60 MB | ✅ Very Safe |
| Android Studio | ~15 min | ~25 MB | ✅ Safest |

---

## 🎯 Recommended Flow

Untuk development/testing:
```bash
.\build_quick.ps1
```

Untuk production/release:
```bash
.\build_safe.ps1
# atau build via Android Studio
```

---

## 📝 Notes

- APK release ada di: `build/app/outputs/flutter-apk/app-release.apk`
- APK debug ada di: `build/app/outputs/flutter-apk/app-debug.apk`
- Jika build berhasil, install ke HP: `flutter install`
