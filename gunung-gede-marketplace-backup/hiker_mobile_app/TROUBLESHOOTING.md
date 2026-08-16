# 🔧 Troubleshooting Guide - Flutter App

## Common Issues & Solutions

---

## ✅ Issue #1: AGP 9+ Compatibility Error (FIXED)

### Error Message:
```
Starting AGP 9+, only the new DSL interface will be read. This results in a build 
failure when applying the Flutter Gradle plugin...
```

### ✅ Solution (Applied):
Added `android.newDsl=false` to `android/gradle.properties`

**File**: `hiker_mobile_app/android/gradle.properties`
```properties
# Opt out of AGP 9+ new DSL (temporary fix until Flutter is updated)
android.newDsl=false
```

### Alternative Solutions:

#### Option 1: Upgrade Flutter (Recommended for Long-term)
```bash
flutter upgrade
flutter pub get
```

#### Option 2: Downgrade AGP (If Option 1 doesn't work)
Edit `android/settings.gradle.kts`:
```kotlin
plugins {
    id("com.android.application") version "8.3.0" apply false
}
```

### Verification:
```bash
cd hiker_mobile_app
flutter clean
flutter pub get
flutter run
```

---

## Issue #2: Flutter Not Found

### Error:
```
'flutter' is not recognized as an internal or external command
```

### Solution:
1. Install Flutter SDK: https://docs.flutter.dev/get-started/install/windows
2. Add to PATH: `C:\src\flutter\bin`
3. Verify: `flutter doctor`

---

## Issue #3: Google Services Error

### Error:
```
google-services.json not found
```

### Solution:
1. Download from Firebase Console
2. Place in: `android/app/google-services.json`
3. Or disable Firebase temporarily in `android/app/build.gradle.kts`:
```kotlin
plugins {
    id("com.android.application")
    // Comment this line temporarily:
    // id("com.google.gms.google-services")
    id("kotlin-android")
    id("dev.flutter.flutter-gradle-plugin")
}
```

---

## Issue #4: API Connection Failed

### Error:
```
"Tidak dapat terhubung ke server"
```

### Check:
1. Backend running: `php artisan serve`
2. Correct API URL in `lib/services/api_service.dart`:
```dart
final String baseUrl = 'http://10.0.2.2:8000/api'; // Android Emulator
// OR
final String baseUrl = 'http://localhost:8000/api'; // iOS Simulator
// OR
final String baseUrl = 'http://192.168.x.x:8000/api'; // Physical Device
```

3. Check network permissions in `android/app/src/main/AndroidManifest.xml`:
```xml
<uses-permission android:name="android.permission.INTERNET" />
```

---

## Issue #5: OTP Not Received

### Causes:
- WhatsApp API not configured
- Invalid phone number format
- Rate limiting

### Check:
1. Laravel logs: `tail -f storage/logs/laravel.log`
2. WhatsApp API credentials in `.env`
3. Phone format: `+62812xxxxx` or `0812xxxxx`

---

## Issue #6: Gradle Build Failed

### Error:
```
Execution failed for task ':app:compileDebugKotlin'
```

### Solution:
```bash
cd android
./gradlew clean
cd ..
flutter clean
flutter pub get
flutter run
```

---

## Issue #7: Memory Issues During Build

### Error:
```
OutOfMemoryError: Java heap space
```

### Solution (Already Applied):
`android/gradle.properties`:
```properties
org.gradle.jvmargs=-Xmx8G -XX:MaxMetaspaceSize=4G -XX:ReservedCodeCacheSize=512m
```

If still failing, reduce to:
```properties
org.gradle.jvmargs=-Xmx4G -XX:MaxMetaspaceSize=2G
```

---

## Issue #8: Google Sign-In Not Working

### Causes:
- Missing SHA-1 fingerprint
- Wrong OAuth client ID
- `google-services.json` not configured

### Solution:
1. Get SHA-1:
```bash
cd android
./gradlew signingReport
```

2. Add SHA-1 to Firebase Console → Project Settings → Android App

3. Download new `google-services.json`

4. Verify OAuth client ID in `lib/services/api_service.dart`

---

## Issue #9: App Crashes on Startup

### Debug Steps:
1. Check logs:
```bash
flutter logs
```

2. Run in debug mode:
```bash
flutter run --verbose
```

3. Check for null safety issues:
```bash
flutter analyze
```

---

## Issue #10: Hot Reload Not Working

### Solution:
```bash
# Stop app
# Then run with hot reload enabled:
flutter run --hot

# In terminal:
# Press 'r' for hot reload
# Press 'R' for hot restart
```

---

## Quick Commands Reference

### Clean & Rebuild
```bash
flutter clean
flutter pub get
cd android
./gradlew clean
cd ..
flutter run
```

### Check Dependencies
```bash
flutter doctor -v
flutter pub outdated
```

### Update Dependencies
```bash
flutter pub upgrade
```

### Analyze Code
```bash
flutter analyze
flutter analyze --suggestions
```

### Format Code
```bash
flutter format lib/
```

### Build Release APK
```bash
flutter build apk --release
```

### Build App Bundle
```bash
flutter build appbundle --release
```

---

## Environment Checks

### Check Flutter Installation
```bash
flutter doctor -v
```

Expected output should show:
- ✅ Flutter (installed, correct version)
- ✅ Android toolchain (Android SDK, platform tools)
- ✅ Android Studio (plugins installed)
- ✅ Connected device or emulator

### Check Gradle Version
```bash
cd android
./gradlew --version
```

### Check Java Version
```bash
java -version
```

Should be Java 17 (for AGP 9+)

---

## Network Configuration

### For Android Emulator:
```dart
// Use 10.0.2.2 to access localhost
final String baseUrl = 'http://10.0.2.2:8000/api';
```

### For iOS Simulator:
```dart
// Use localhost
final String baseUrl = 'http://localhost:8000/api';
```

### For Physical Device:
```dart
// Use computer's IP address
final String baseUrl = 'http://192.168.1.100:8000/api';
```

Find your IP:
- Windows: `ipconfig`
- Mac/Linux: `ifconfig`

---

## Performance Optimization

### If App is Slow:
1. Enable release mode:
```bash
flutter run --release
```

2. Profile performance:
```bash
flutter run --profile
```

3. Check for memory leaks:
```bash
flutter run --profile
# Then open DevTools
```

---

## Testing Tips

### Run Specific Test
```bash
flutter test test/widget_test.dart
```

### Integration Test
```bash
flutter drive --target=test_driver/app.dart
```

### Check Coverage
```bash
flutter test --coverage
```

---

## Support Resources

### Official Documentation:
- Flutter: https://docs.flutter.dev
- Flutter Breaking Changes: https://docs.flutter.dev/release/breaking-changes
- AGP Migration: https://docs.flutter.dev/release/breaking-changes/migrate-to-agp-9

### Community:
- Stack Overflow: https://stackoverflow.com/questions/tagged/flutter
- Flutter Discord: https://discord.gg/flutter
- Flutter Dev Google Group: https://groups.google.com/g/flutter-dev

### Project-Specific:
- Backend API: Check Laravel logs
- WhatsApp Integration: Check Fonnte/Twilio logs
- Firebase: Check Firebase Console

---

## Current Known Issues

### Issue: AGP 9+ Compatibility
- **Status**: ✅ Fixed
- **Solution**: Added `android.newDsl=false` to gradle.properties
- **Permanent Fix**: Upgrade to Flutter 3.24+ when available

### Issue: Google Fonts Loading
- **Status**: ⚠️ May be slow on first load
- **Solution**: Pre-cache fonts or bundle them
- **Workaround**: Internet connection required on first app launch

---

## Quick Fix Commands

### Problem: Build failed
```bash
flutter clean && flutter pub get && flutter run
```

### Problem: Gradle issues
```bash
cd android && ./gradlew clean && cd .. && flutter run
```

### Problem: Dependencies outdated
```bash
flutter pub upgrade --major-versions
```

### Problem: Cache corrupted
```bash
flutter pub cache repair
```

---

## Contact & Support

If none of these solutions work:

1. Check Flutter version: `flutter --version`
2. Run diagnostics: `flutter doctor -v`
3. Check project logs: `flutter logs`
4. Create issue with:
   - Flutter version
   - Error message
   - Steps to reproduce
   - Full stack trace

---

**Last Updated**: July 2, 2026  
**Flutter Version**: 3.11.5+  
**AGP Version**: 9.x (opted out via newDsl=false)
