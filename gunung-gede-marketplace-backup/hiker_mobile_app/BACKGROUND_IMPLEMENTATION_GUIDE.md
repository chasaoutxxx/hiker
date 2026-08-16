# 🎨 Panduan Implementasi Background System

## Overview
Sistem background baru dibuat untuk memberikan tampilan visual yang lebih menarik pada aplikasi Gede Trek dengan tema pendakian gunung yang tidak terlalu polos.

## 📦 Komponen Background

### 1. **AppBackground Widget**
Widget utama untuk background dengan pattern dan gradient.

#### Cara Penggunaan:
```dart
import '../core/widgets/app_background.dart';

AppBackground(
  type: BackgroundType.mountain, // Pilih tipe background
  showPattern: true,             // Tampilkan pattern atau tidak
  opacity: 0.04,                 // Opacity pattern (0.0 - 1.0)
  child: Scaffold(
    backgroundColor: Colors.transparent, // Penting: set transparent
    // ... rest of your scaffold
  ),
)
```

### 2. **Tipe Background Available**

#### `BackgroundType.mountain` 🏔️
- **Warna**: Slate 50 → Slate 100 → Green 50
- **Pattern**: Garis gunung
- **Cocok untuk**: Dashboard, Home, Mountain List
- **Vibe**: Fresh, nature-inspired

#### `BackgroundType.forest` 🌲
- **Warna**: Green 50 → Slate 50 → Emerald 50
- **Pattern**: Pohon sederhana
- **Cocok untuk**: Basecamp List, Trail Explorer
- **Vibe**: Natural, outdoor

#### `BackgroundType.sunrise` 🌅
- **Warna**: Orange 50 → Amber 100 → Amber 50
- **Pattern**: Lingkaran (sun-like)
- **Cocok untuk**: Morning greeting, Success pages
- **Vibe**: Warm, energetic

#### `BackgroundType.sky` ☁️
- **Warna**: Blue 50 → Slate 50 → White
- **Pattern**: Lingkaran (cloud-like)
- **Cocok untuk**: Weather screens, Info pages
- **Vibe**: Light, airy

#### `BackgroundType.mist` 🌫️
- **Warna**: Slate 50 → Gray 50 → Gray 100
- **Pattern**: Waves
- **Cocok untuk**: Booking history, Archive
- **Vibe**: Calm, neutral

#### `BackgroundType.clean` ✨
- **Warna**: White → Very light gray
- **Pattern**: Dots minimal
- **Cocok untuk**: Forms, Detail pages dengan banyak content
- **Vibe**: Minimal, professional

## 🎯 Rekomendasi Per Screen

### ✅ Sudah Diimplementasi:
- `dashboard_screen.dart` → `BackgroundType.mountain`
- `basecamp_list_screen.dart` → `BackgroundType.forest`

### 📋 Rekomendasi untuk Screen Lain:

```dart
// Home/Dashboard Screens
dashboard_screen.dart          → BackgroundType.mountain (opacity: 0.04)
main_navigation_screen.dart    → BackgroundType.clean (opacity: 0.02)

// List/Browse Screens
basecamp_list_screen.dart      → BackgroundType.forest (opacity: 0.03) ✅
trail_detail_screen.dart       → BackgroundType.mountain (opacity: 0.04)

// Booking/Transaction Screens
form_pendaftaran_screen.dart   → BackgroundType.clean (opacity: 0.02)
payment_screen.dart            → BackgroundType.clean (opacity: 0.02)
booking_detail_screen.dart     → BackgroundType.mist (opacity: 0.03)
status_booking_screen.dart     → BackgroundType.mist (opacity: 0.03)

// Profile/Personal Screens
hiker_profile_screen.dart      → BackgroundType.sky (opacity: 0.03)
edit_profile_screen.dart       → BackgroundType.clean (opacity: 0.02)
my_tickets_screen.dart         → BackgroundType.sunrise (opacity: 0.03)

// Info/Content Screens
article_detail_screen.dart     → BackgroundType.clean (opacity: 0.02)
notification_screen.dart       → BackgroundType.sky (opacity: 0.03)
wishlist_screen.dart           → BackgroundType.sunrise (opacity: 0.03)

// Other Screens
invoice_screen.dart            → BackgroundType.clean (opacity: 0.01)
ticket_detail_screen.dart      → BackgroundType.mountain (opacity: 0.04)
rental_checkout_screen.dart    → BackgroundType.clean (opacity: 0.02)
reschedule_screen.dart         → BackgroundType.mist (opacity: 0.03)
```

## 🛠️ Step-by-Step Implementation

### Step 1: Import Widget
```dart
import '../core/widgets/app_background.dart';
```

### Step 2: Wrap Scaffold
```dart
// BEFORE
return Scaffold(
  backgroundColor: SomeColor,
  appBar: AppBar(...),
  body: ...,
);

// AFTER
return AppBackground(
  type: BackgroundType.mountain,
  showPattern: true,
  opacity: 0.04,
  child: Scaffold(
    backgroundColor: Colors.transparent, // ⚠️ PENTING!
    appBar: AppBar(
      backgroundColor: Colors.white, // atau biarkan default
      ...
    ),
    body: ...,
  ),
);
```

### Step 3: Adjust AppBar if Needed
```dart
appBar: AppBar(
  backgroundColor: Colors.white,           // Solid white untuk kontras
  // atau
  backgroundColor: Colors.white.withOpacity(0.95), // Translucent
  elevation: 0,                            // Remove shadow
  scrolledUnderElevation: 0,               // No elevation when scrolled
  // ...
),
```

## 🎨 Advanced Usage

### A. SimpleBackground (untuk halaman dengan banyak konten)
```dart
SimpleBackground(
  baseColor: Color(0xFFF8FAFC),
  child: Scaffold(...),
)
```

### B. CardBackground (untuk komponen card)
```dart
CardBackground(
  padding: EdgeInsets.all(16),
  borderRadius: BorderRadius.circular(16),
  child: Column(
    children: [
      // Your card content
    ],
  ),
)
```

### C. Custom Opacity per Screen
```dart
// Untuk halaman dengan banyak gambar/foto
AppBackground(
  type: BackgroundType.mountain,
  opacity: 0.02, // Lebih subtle
  ...
)

// Untuk halaman dengan sedikit konten
AppBackground(
  type: BackgroundType.forest,
  opacity: 0.06, // Lebih terlihat
  ...
)
```

## ⚠️ Hal yang Perlu Diperhatikan

### 1. **Transparent Background Scaffold**
```dart
// ✅ BENAR
Scaffold(
  backgroundColor: Colors.transparent,
  ...
)

// ❌ SALAH
Scaffold(
  backgroundColor: Color(0xFFF8FAFC), // Akan menutupi background
  ...
)
```

### 2. **AppBar Color**
```dart
// ✅ BENAR - Solid white untuk kontras
AppBar(
  backgroundColor: Colors.white,
  elevation: 0,
  ...
)

// ⚠️ HATI-HATI - Transparent akan menampilkan pattern di belakang
AppBar(
  backgroundColor: Colors.transparent,
  ...
)
```

### 3. **Card/Container Color**
Pastikan card tetap putih atau dengan opacity rendah:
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

## 🎯 Tips & Best Practices

### 1. **Consistency**
- Gunakan background type yang sama untuk screen sejenis
- Dashboard/Main → mountain
- List/Browse → forest atau mountain
- Forms/Transactional → clean
- Profile/Personal → sky atau sunrise

### 2. **Performance**
- Pattern sudah di-cache otomatis oleh CustomPainter
- Tidak perlu khawatir tentang performance impact

### 3. **Accessibility**
- Pastikan contrast ratio tetap baik antara text dan background
- Opacity pattern jangan terlalu tinggi (max 0.06)

### 4. **Testing**
Test di:
- Light mode
- Dark mode (jika ada)
- Different screen sizes
- Dengan banyak konten vs sedikit konten

## 📊 Opacity Guidelines

```
0.01 - 0.02  → Ultra subtle (untuk forms, invoices)
0.03 - 0.04  → Subtle (untuk dashboard, lists) ← RECOMMENDED
0.05 - 0.06  → Visible (untuk empty states, decorative pages)
0.07+        → Too strong (avoid)
```

## 🚀 Quick Implementation Checklist

Per screen, check:
- [ ] Import AppBackground widget
- [ ] Wrap Scaffold dengan AppBackground
- [ ] Set Scaffold backgroundColor ke transparent
- [ ] Pilih BackgroundType yang sesuai
- [ ] Set opacity yang tepat (0.03-0.04 recommended)
- [ ] Test tampilan dengan konten penuh
- [ ] Verify AppBar masih terlihat jelas
- [ ] Check card/container masih kontras

## 📝 Notes

- Background system ini menggantikan `backgroundColor` yang polos
- Pattern dibuat dengan CustomPainter untuk performance optimal
- Gradasi subtle untuk tidak mengganggu konten utama
- Vignette effect di tepi untuk depth perception

---

**Dibuat**: 2026
**Updated**: -
**Maintainer**: Flutter Team
