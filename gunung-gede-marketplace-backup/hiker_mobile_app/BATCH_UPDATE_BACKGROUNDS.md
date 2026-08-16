# 🚀 Batch Update Script - Apply Background to All Screens

## Screen-by-Screen Update Checklist

### ✅ COMPLETED
- [x] `dashboard_screen.dart` → BackgroundType.mountain
- [x] `basecamp_list_screen.dart` → BackgroundType.forest
- [x] `booking_detail_screen.dart` → BackgroundType.mist
- [x] `hiker_profile_screen.dart` → BackgroundType.sky

### 📋 TODO - Screens that Need Background

#### High Priority (User-Facing, Frequently Used)
- [ ] `form_pendaftaran_screen.dart` → BackgroundType.clean
- [ ] `payment_screen.dart` → BackgroundType.clean
- [ ] `status_booking_screen.dart` → BackgroundType.mist
- [ ] `my_tickets_screen.dart` → BackgroundType.sunrise
- [ ] `ticket_detail_screen.dart` → BackgroundType.mountain

#### Medium Priority (Feature Screens)
- [ ] `trail_detail_screen.dart` → BackgroundType.mountain
- [ ] `basecamp_detail_screen.dart` → BackgroundType.forest
- [ ] `package_detail_screen.dart` → BackgroundType.clean
- [ ] `notification_screen.dart` → BackgroundType.sky
- [ ] `wishlist_screen.dart` → BackgroundType.sunrise

#### Low Priority (Utility/Secondary Screens)
- [ ] `edit_profile_screen.dart` → BackgroundType.clean
- [ ] `article_detail_screen.dart` → BackgroundType.clean
- [ ] `invoice_screen.dart` → BackgroundType.clean
- [ ] `rental_checkout_screen.dart` → BackgroundType.clean
- [ ] `reschedule_screen.dart` → BackgroundType.mist

#### Special Cases (Already has custom design)
- [ ] `login_screen.dart` → Skip (sudah ada gradient bagus)
- [ ] `register_screen.dart` → Skip (sudah ada gradient bagus)
- [ ] `onboarding_screen.dart` → Skip (sudah ada design khusus)
- [ ] `main_navigation_screen.dart` → Evaluate (mungkin BackgroundType.clean)

---

## Quick Reference: Common Changes

### 1. Import Statement (Add this)
```dart
import '../core/widgets/app_background.dart';
```

### 2. Wrap Scaffold
**FIND:**
```dart
return Scaffold(
  backgroundColor: GedeTrekColors.background,  // atau Color(0xFFF8FAFC)
  appBar: AppBar(...),
```

**REPLACE WITH:**
```dart
return AppBackground(
  type: BackgroundType.XXX,  // pilih sesuai rekomendasi
  showPattern: true,
  opacity: 0.03,  // atau 0.02 untuk clean type
  child: Scaffold(
    backgroundColor: Colors.transparent,
    appBar: AppBar(
      backgroundColor: Colors.white,  // tambahkan jika belum ada
      ...
    ),
```

### 3. Close Scaffold Properly
Tambahkan closing parenthesis untuk AppBackground wrapper di akhir build method.

---

## Background Type Quick Guide

| Screen Type | Background Type | Opacity |
|------------|----------------|---------|
| Dashboard/Home | `mountain` | 0.04 |
| List/Browse | `forest` atau `mountain` | 0.03 |
| Booking/History | `mist` | 0.03 |
| Profile/Settings | `sky` | 0.03 |
| Success/Achievement | `sunrise` | 0.03 |
| Forms/Transactional | `clean` | 0.02 |

---

## Testing After Update

Per screen, verify:
1. Background terlihat subtle, tidak mengganggu konten
2. Text masih readable (contrast baik)
3. AppBar tetap solid/kontras
4. Card/container masih terlihat jelas
5. No layout shift atau overflow
6. Performance tetap smooth

---

## Implementation Order

### Phase 1: Critical User Screens (Do First)
1. form_pendaftaran_screen.dart
2. payment_screen.dart
3. my_tickets_screen.dart
4. ticket_detail_screen.dart
5. status_booking_screen.dart

### Phase 2: Feature Screens
1. trail_detail_screen.dart
2. basecamp_detail_screen.dart
3. package_detail_screen.dart
4. notification_screen.dart
5. wishlist_screen.dart

### Phase 3: Remaining Screens
1. edit_profile_screen.dart
2. article_detail_screen.dart
3. invoice_screen.dart
4. rental_checkout_screen.dart
5. reschedule_screen.dart

---

## Notes
- Update ini bersifat visual improvement, tidak mengubah logic
- Safe untuk di-commit per batch (phase)
- Bisa di-rollback dengan mudah jika ada issue
- Test di real device jika memungkinkan
