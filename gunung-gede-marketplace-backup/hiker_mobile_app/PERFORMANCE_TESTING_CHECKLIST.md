# 🧪 Performance Testing Checklist - Gede Booking Hiker App

## 📋 Pre-Testing Setup

### 1. Install Dependencies
```bash
cd hiker_mobile_app
flutter pub get
```

### 2. Run Flutter Doctor
```bash
flutter doctor -v
```

### 3. Enable Performance Overlay
Tambahkan flag `--profile` saat build untuk accurate performance measurement.

---

## ✅ Phase 6: Verification Tests

### Test 1: Build & Compile Verification
**Objective**: Memastikan aplikasi dapat di-build tanpa error.

```bash
# Clean build
flutter clean
flutter pub get

# Build debug APK
flutter build apk --debug

# Expected Result: ✅ Build successful
```

**Status**: [ ] Passed [ ] Failed

**Notes**: 
_____________________________________________________

---

### Test 2: Static Analysis
**Objective**: Memastikan tidak ada error atau warning dari analyzer.

```bash
# Run analyzer
flutter analyze

# Expected Result: ✅ No issues found
```

**Status**: [ ] Passed [ ] Failed

**Issues Found**:
_____________________________________________________

---

### Test 3: Startup Time Measurement
**Objective**: Memastikan startup time < 2 detik.

**Steps**:
1. Close app completely
2. Cold start app
3. Measure time dari tap icon sampai UI fully loaded
4. Repeat 3 times, ambil average

**Results**:
- Attempt 1: _____ ms
- Attempt 2: _____ ms  
- Attempt 3: _____ ms
- **Average: _____ ms**

**Expected**: < 2000ms (2 seconds)

**Status**: [ ] Passed [ ] Failed

---

### Test 4: Frame Rate Check (60 FPS)
**Objective**: Memastikan tidak ada frame skipping selama navigasi.

**Steps**:
1. Enable Performance Overlay: `flutter run --profile`
2. Navigate through all screens
3. Check for red bars (dropped frames)

**Screens Tested**:
- [ ] Splash Screen → smooth transition
- [ ] Dashboard → no jank
- [ ] Basecamp List → smooth scrolling
- [ ] My Tickets → smooth scrolling
- [ ] Profile Screen → no jank
- [ ] Booking Detail → no jank

**Dropped Frames Count**: _____

**Expected**: 0 dropped frames

**Status**: [ ] Passed [ ] Failed

---

### Test 5: Memory Usage Check
**Objective**: Memastikan memory usage < 150 MB pada startup.

**Steps**:
1. Run: `flutter run --profile`
2. Open DevTools: `flutter pub global run devtools`
3. Check Memory tab
4. Record memory usage after app fully loaded

**Memory Usage**:
- Initial: _____ MB
- After Login: _____ MB
- After Navigation: _____ MB
- **Peak: _____ MB**

**Expected**: < 150 MB

**Status**: [ ] Passed [ ] Failed

---

### Test 6: Network Calls Optimization
**Objective**: Memastikan API calls berjalan parallel, bukan sequential.

**Steps**:
1. Run app with network logging
2. Login ke aplikasi
3. Check log untuk API call timing
4. Verify Future.wait() digunakan

**Expected Log Pattern**:
```
API_PERF: Starting parallel calls...
API_PERF: Fetching bookings...
API_PERF: Fetching profile...
API_PERF: Fetching notifications...
API_PERF: All calls completed in XXXms
```

**Actual Timing**: _____ ms

**Status**: [ ] Passed [ ] Failed

---

### Test 7: Image Caching Verification
**Objective**: Memastikan images di-cache dan tidak di-load ulang.

**Steps**:
1. Run app
2. Navigate ke screen dengan images (Basecamp List)
3. Check network tab - images loaded
4. Navigate away and back
5. Check network tab - images NOT loaded (from cache)

**Network Calls**:
- First Load: _____ image requests
- Second Load: _____ image requests (should be 0)

**Status**: [ ] Passed [ ] Failed

---

### Test 8: Splash Screen Transition
**Objective**: Memastikan splash screen smooth dan tidak blocking.

**Steps**:
1. Cold start app
2. Observe splash screen animation
3. Check transition ke home screen
4. Verify no janky animation

**Observations**:
- [ ] Logo animation smooth
- [ ] Loading indicator visible
- [ ] Transition to home smooth
- [ ] No white flash

**Status**: [ ] Passed [ ] Failed

---

### Test 9: Background Service Initialization
**Objective**: Memastikan Firebase/FCM/Notifications tidak blocking UI.

**Steps**:
1. Add debug logs di main.dart
2. Run app
3. Check log timing:
   ```
   APP_PERF: runApp() called
   APP_PERF: First frame rendered
   APP_PERF: Initializing Firebase...
   APP_PERF: Firebase initialized
   ```

**Expected Order**: runApp → First Frame → Services

**Actual Log**:
_____________________________________________________

**Status**: [ ] Passed [ ] Failed

---

### Test 10: API Service Constructor Test
**Objective**: Memastikan ApiService constructor lightweight (non-blocking).

**Steps**:
1. Add timing logs:
   ```dart
   ApiService() {
     final start = DateTime.now();
     _initialize();
     final end = DateTime.now();
     debugPrint('ApiService constructor: ${end.difference(start).inMilliseconds}ms');
   }
   ```

2. Run app
3. Check log

**Constructor Time**: _____ ms

**Expected**: < 10ms (instant)

**Status**: [ ] Passed [ ] Failed

---

### Test 11: Pusher Connection Deferral
**Objective**: Memastikan Pusher tidak blocking fetchProfile().

**Steps**:
1. Add timing logs di fetchProfile():
   ```dart
   final start = DateTime.now();
   // ... fetch profile logic
   final end = DateTime.now();
   debugPrint('fetchProfile completed in ${end.difference(start).inMilliseconds}ms');
   ```

2. Run app and login
3. Check log timing

**fetchProfile Time**: _____ ms

**Expected**: < 500ms (tidak termasuk Pusher connection)

**Status**: [ ] Passed [ ] Failed

---

### Test 12: Low-End Device Test
**Objective**: Test pada device dengan spec rendah.

**Test Device**: _____________________________

**Device Specs**:
- RAM: _____
- Android Version: _____
- Chipset: _____

**Performance**:
- Startup Time: _____ ms
- Dropped Frames: _____
- Memory Usage: _____ MB
- Scrolling Performance: [ ] Smooth [ ] Janky

**Status**: [ ] Passed [ ] Failed

---

### Test 13: Slow Network Test
**Objective**: Memastikan loading states bekerja dengan baik pada jaringan lambat.

**Steps**:
1. Enable network throttling (Developer Options → Slow Network)
2. Run app
3. Check loading indicators tampil
4. Verify timeout handling

**Observations**:
- [ ] Loading indicators visible
- [ ] No app freeze
- [ ] Timeout handled gracefully
- [ ] Error messages clear

**Status**: [ ] Passed [ ] Failed

---

### Test 14: Offline Mode Test
**Objective**: Memastikan app tidak crash saat offline.

**Steps**:
1. Turn off internet
2. Run app
3. Try to navigate

**Observations**:
- [ ] App tidak crash
- [ ] Error messages appropriate
- [ ] Cached data still visible
- [ ] Retry mechanism works

**Status**: [ ] Passed [ ] Failed

---

### Test 15: Memory Leak Check
**Objective**: Memastikan tidak ada memory leak.

**Steps**:
1. Run app dengan DevTools Memory Profiler
2. Navigate ke semua screens multiple times
3. Check memory usage trend
4. Trigger garbage collection
5. Memory should drop back

**Memory Trend**:
- Start: _____ MB
- After 10 navigations: _____ MB
- After GC: _____ MB

**Expected**: Memory kembali ke baseline after GC

**Status**: [ ] Passed [ ] Failed

---

## 📊 Overall Performance Score

### Metrics Summary

| Metric | Target | Actual | Status |
|--------|--------|--------|--------|
| Startup Time | < 2000ms | _____ ms | ⬜ |
| Dropped Frames | 0 | _____ | ⬜ |
| Memory Usage | < 150 MB | _____ MB | ⬜ |
| API Parallel Calls | Yes | _____ | ⬜ |
| Image Caching | Yes | _____ | ⬜ |
| Constructor Time | < 10ms | _____ ms | ⬜ |

### Overall Status
- [ ] ✅ All tests passed - Ready for production
- [ ] ⚠️ Some tests failed - Needs optimization
- [ ] ❌ Critical tests failed - Major issues

---

## 🐛 Issues Found

### Issue 1
**Severity**: [ ] Critical [ ] Major [ ] Minor

**Description**:
_____________________________________________________

**Steps to Reproduce**:
_____________________________________________________

**Expected Behavior**:
_____________________________________________________

**Actual Behavior**:
_____________________________________________________

**Fix Applied**:
_____________________________________________________

---

### Issue 2
**Severity**: [ ] Critical [ ] Major [ ] Minor

**Description**:
_____________________________________________________

---

## ✅ Sign-Off

**Tested By**: _____________________________

**Date**: _____________________________

**Environment**:
- Flutter Version: _____
- Dart Version: _____
- Device: _____
- Android Version: _____

**Conclusion**:
_____________________________________________________
_____________________________________________________
_____________________________________________________

**Recommendation**:
- [ ] Approve for release
- [ ] Needs minor fixes
- [ ] Needs major rework

---

**Last Updated**: 2026-07-02
**Version**: 1.0.0
