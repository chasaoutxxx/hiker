# 🎨 Background System - Gede Trek Hiker App

## ✨ Overview

Sistem background baru telah diimplementasikan untuk memberikan tampilan visual yang lebih menarik pada aplikasi **Gede Trek** dengan tema pendakian gunung. Background ini menggunakan gradasi warna subtle dengan pattern yang tidak mengganggu konten utama.

---

## 📦 Apa yang Sudah Dibuat?

### 1. **Widget Background Reusable**
File: `lib/core/widgets/app_background.dart`

Widget ini menyediakan:
- ✅ 6 tipe background dengan tema berbeda (mountain, forest, sunrise, sky, mist, clean)
- ✅ Pattern custom painter (mountain peaks, trees, circles, waves, dots)
- ✅ Gradient warna yang subtle dan konsisten
- ✅ Vignette effect di tepi untuk depth
- ✅ Performance optimal dengan caching

### 2. **Helper Widgets**
- `SimpleBackground` - untuk halaman dengan banyak konten
- `CardBackground` - untuk komponen card dengan gradient subtle

---

## 🎯 6 Tipe Background Available

### 1. **Mountain** 🏔️
```dart
BackgroundType.mountain
```
- **Gradasi**: Slate 50 → Slate 100 → Green 50
- **Pattern**: Mountain peaks
- **Cocok untuk**: Dashboard, home, mountain lists
- **Vibe**: Fresh, adventurous

### 2. **Forest** 🌲
```dart
BackgroundType.forest
```
- **Gradasi**: Green 50 → Slate 50 → Emerald 50  
- **Pattern**: Simple tree shapes
- **Cocok untuk**: Basecamp lists, trail explorer
- **Vibe**: Natural, outdoor

### 3. **Sunrise** 🌅
```dart
BackgroundType.sunrise
```
- **Gradasi**: Orange 50 → Amber 100 → Amber 50
- **Pattern**: Sun circles
- **Cocok untuk**: Success pages, tickets, achievements
- **Vibe**: Warm, energetic

### 4. **Sky** ☁️
```dart
BackgroundType.sky
```
- **Gradasi**: Blue 50 → Slate 50 → White
- **Pattern**: Cloud circles
- **Cocok untuk**: Profile, notifications
- **Vibe**: Light, airy

### 5. **Mist** 🌫️
```dart
BackgroundType.mist
```
- **Gradasi**: Slate 50 → Gray 50 → Gray 100
- **Pattern**: Gentle waves
- **Cocok untuk**: Booking history, archives
- **Vibe**: Calm, neutral

### 6. **Clean** ✨
```dart
BackgroundType.clean
```
- **Gradasi**: White → Light gray
- **Pattern**: Minimal dots
- **Cocok untuk**: Forms, detail pages dengan banyak content
- **Vibe**: Professional, minimal

---

## ✅ Screen yang Sudah Diimplementasi

| Screen | Background Type | Status |
|--------|----------------|--------|
| `dashboard_screen.dart` | Mountain | ✅ Done |
| `basecamp_list_screen.dart` | Forest | ✅ Done |
| `booking_detail_screen.dart` | Mist | ✅ Done |
| `hiker_profile_screen.dart` | Sky | ✅ Done |
| `my_tickets_screen.dart` | Sunrise | ✅ Done |

---

## 🚀 Cara Menggunakan

### Basic Usage

```dart
import '../core/widgets/app_background.dart';

@override
Widget build(BuildContext context) {
  return AppBackground(
    type: BackgroundType.mountain,  // Pilih tipe
    showPattern: true,               // Tampilkan pattern
    opacity: 0.04,                   // Opacity pattern (0.0-1.0)
    child: Scaffold(
      backgroundColor: Colors.transparent,  // ⚠️ PENTING!
      appBar: AppBar(
        backgroundColor: Colors.white,  // Untuk kontras
        ...
      ),
      body: ...,
    ),
  );
}
```

### Advanced Usage

**SimpleBackground** untuk halaman content-heavy:
```dart
SimpleBackground(
  baseColor: Color(0xFFF8FAFC),
  child: Scaffold(...),
)
```

**CardBackground** untuk komponen card:
```dart
CardBackground(
  padding: EdgeInsets.all(16),
  borderRadius: BorderRadius.circular(16),
  child: Column(...),
)
```

---

## 📋 Rekomendasi Screen Mapping

```dart
// Dashboard & Main
dashboard_screen → BackgroundType.mountain (opacity: 0.04)
main_navigation_screen → BackgroundType.clean (opacity: 0.02)

// Browsing & Lists
basecamp_list_screen → BackgroundType.forest (opacity: 0.03)
trail_detail_screen → BackgroundType.mountain (opacity: 0.04)

// Booking & Transactions
form_pendaftaran_screen → BackgroundType.clean (opacity: 0.02)
payment_screen → BackgroundType.clean (opacity: 0.02)
booking_detail_screen → BackgroundType.mist (opacity: 0.03)
status_booking_screen → BackgroundType.mist (opacity: 0.03)

// Profile & Personal
hiker_profile_screen → BackgroundType.sky (opacity: 0.03)
edit_profile_screen → BackgroundType.clean (opacity: 0.02)
my_tickets_screen → BackgroundType.sunrise (opacity: 0.03)
ticket_detail_screen → BackgroundType.mountain (opacity: 0.04)

// Content & Info
article_detail_screen → BackgroundType.clean (opacity: 0.02)
notification_screen → BackgroundType.sky (opacity: 0.03)
wishlist_screen → BackgroundType.sunrise (opacity: 0.03)
invoice_screen → BackgroundType.clean (opacity: 0.01)

// Utilities
rental_checkout_screen → BackgroundType.clean (opacity: 0.02)
reschedule_screen → BackgroundType.mist (opacity: 0.03)
package_detail_screen → BackgroundType.clean (opacity: 0.02)
basecamp_detail_screen → BackgroundType.forest (opacity: 0.03)
```

---

## ⚙️ Opacity Guidelines

```
0.01 - 0.02  →  Ultra subtle (forms, invoices, text-heavy pages)
0.03 - 0.04  →  Subtle (dashboard, lists) ← RECOMMENDED
0.05 - 0.06  →  Visible (empty states, decorative pages)
0.07+        →  Too strong (avoid!)
```

---

## ⚠️ Important Notes

### 1. **Scaffold Background MUST be Transparent**
```dart
// ✅ CORRECT
Scaffold(
  backgroundColor: Colors.transparent,
  ...
)

// ❌ WRONG - akan menutupi background pattern
Scaffold(
  backgroundColor: Color(0xFFF8FAFC),
  ...
)
```

### 2. **AppBar Should Stay Solid**
```dart
// ✅ RECOMMENDED
AppBar(
  backgroundColor: Colors.white,
  elevation: 0,
  ...
)
```

### 3. **Card/Container Tetap Kontras**
Pastikan card tetap terlihat jelas:
```dart
Container(
  decoration: BoxDecoration(
    color: Colors.white,  // atau Colors.white.withOpacity(0.95)
    borderRadius: BorderRadius.circular(16),
    boxShadow: [...],
  ),
  ...
)
```

---

## 🎨 Design Principles

1. **Subtle First** - Background mendukung konten, bukan mengalihkan perhatian
2. **Consistency** - Screen sejenis menggunakan background type yang sama
3. **Performance** - Pattern di-cache, smooth scrolling tetap terjaga
4. **Accessibility** - Contrast ratio tetap baik untuk readability
5. **Theme Cohesion** - Warna dan pattern selaras dengan tema pendakian

---

## 📚 Dokumentasi Lengkap

Lihat file berikut untuk panduan lebih detail:
- `BACKGROUND_IMPLEMENTATION_GUIDE.md` - Tutorial lengkap implementasi
- `BATCH_UPDATE_BACKGROUNDS.md` - Checklist update untuk semua screen

---

## 🔧 Troubleshooting

### Pattern tidak terlihat?
- Check opacity value (mungkin terlalu rendah)
- Pastikan `showPattern: true`
- Verify Scaffold `backgroundColor: Colors.transparent`

### Background terlalu ramai?
- Turunkan opacity (coba 0.02)
- Atau ganti ke `BackgroundType.clean`
- Atau set `showPattern: false`

### Performance issue?
- Pattern sudah optimal dengan CustomPainter
- Jika masih issue, gunakan `SimpleBackground` sebagai gantinya

---

## 🎯 Next Steps

Untuk melanjutkan implementasi ke screen lain:

1. Baca `BACKGROUND_IMPLEMENTATION_GUIDE.md`
2. Pilih screen dari `BATCH_UPDATE_BACKGROUNDS.md`
3. Follow 3-step implementation:
   - Import widget
   - Wrap Scaffold
   - Set Scaffold transparent
4. Test tampilan
5. Commit per batch

---

## 📊 Visual Preview

```
Mountain Background (Dashboard)
═══════════════════════════════
░░░░░░░░░░░░░░░░░░░░░░░░░░░░░
░░░░░▲░░░▲░░░░▲░░░░▲░░░▲░░░░
░░░░░░░░░░░░░░░░░░░░░░░░░░░░░
Gradient: Slate → Green

Forest Background (Basecamp List)
═══════════════════════════════
░░░░░░░░░░░░░░░░░░░░░░░░░░░░░
░░♠░░░♠░░░♠░░░♠░░░♠░░░♠░░░
░░░░░░░░░░░░░░░░░░░░░░░░░░░░░
Gradient: Green → Emerald

Sunrise Background (My Tickets)
═══════════════════════════════
░░░░░░░░░░░░░░░░░░░░░░░░░░░░░
░○░░○░░○░░○░░○░░○░░○░░○░░
░░░░░░░░░░░░░░░░░░░░░░░░░░░░░
Gradient: Orange → Amber
```

---

**Dibuat**: 2 Juli 2026  
**Version**: 1.0  
**Status**: Production Ready ✅  
**Maintainer**: Flutter Development Team

---

## 💡 Tips

- **Consistency is key** - Gunakan background type yang sama untuk kategori screen yang sama
- **Test di real device** - Simulator mungkin terlihat berbeda
- **User feedback** - Monitor apakah background mengganggu atau justru meningkatkan UX
- **Iterate** - Opacity bisa disesuaikan based on user preference

Selamat menggunakan sistem background baru! 🎉🏔️
