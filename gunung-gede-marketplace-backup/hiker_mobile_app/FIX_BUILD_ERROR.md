# 🔧 Fix: Invalid depfile Error

## Error Message
```
Invalid depfile: D:\Project\Gunung Gede\gunung-gede-marketplace\hiker_mobile_app\.dart_tool\flutter_build\57b37504aa8a3f76fcf33dac971bf546\flutter_assets.d
```

## Root Cause
- Corrupted build cache di folder `.dart_tool`
- Flutter build state tidak konsisten
- Leftover files dari previous build

---

## 🚀 Quick Fix (Recommended)

### Option 1: Using Batch Script (Windows)
```bash
# Jalankan script ini di folder hiker_mobile_app
rebuild.bat
```

Script ini akan otomatis:
1. ✅ Clean semua cache folder
2. ✅ Run flutter pub get
3. ✅ Run flutter analyze
4. ✅ Siap untuk build

### Option 2: Manual Commands
```bash
# 1. Clean cache
flutter clean

# 2. Delete additional cache folders
rmdir /s /q .dart_tool
rmdir /s /q build
rmdir /s /q android\.gradle

# 3. Get dependencies
flutter pub get

# 4. Build
flutter build apk --debug
```

### Option 3: Clean Build Script Only
```bash
# Hanya clean cache (tanpa rebuild)
clean_build.bat

# Lalu manual run
flutter pub get
flutter run
```

---

## 🔍 Detailed Steps

### Step 1: Clean Build Cache
```bash
cd hiker_mobile_app
flutter clean
```

**What it does:**
- Deletes `build/` folder
- Deletes `.dart_tool/` folder
- Resets build state

### Step 2: Delete Additional Caches
```bash
# Windows Command Prompt
rmdir /s /q .dart_tool
rmdir /s /q build
rmdir /s /q android\.gradle
rmdir /s /q android\app\build
del /f /q pubspec.lock
```

**What it does:**
- Removes ALL cached build artifacts
- Forces fresh build

### Step 3: Get Dependencies
```bash
flutter pub get
```

**Expected output:**
```
Running "flutter pub get" in hiker_mobile_app...
Resolving dependencies... 
+ cached_network_image 3.3.1
+ flutter 0.0.0 from sdk flutter
...
Got dependencies!
```

### Step 4: Verify Installation
```bash
flutter doctor -v
```

**Check for:**
- ✅ Flutter version installed
- ✅ Android toolchain
- ✅ Connected devices

### Step 5: Build Again
```bash
# For debug build
flutter build apk --debug

# Or run directly on device
flutter run
```

---

## ⚠️ If Error Persists

### Check 1: Flutter Version
```bash
flutter --version
```

**Expected**: Flutter 3.x.x or higher

**Fix if outdated:**
```bash
flutter upgrade
```

### Check 2: Pub Cache
```bash
# Clear pub cache (last resort)
flutter pub cache repair
```

### Check 3: Android Gradle Cache
```bash
cd android
.\gradlew clean
cd ..
```

### Check 4: File Permissions
- Pastikan folder tidak read-only
- Run CMD/PowerShell as Administrator jika perlu

### Check 5: Antivirus
- Beberapa antivirus lock `.dart_tool` folder
- Tambahkan exception untuk project folder

---

## 🎯 Prevention Tips

### 1. Always Use Flutter Clean After:
- Changing dependencies di `pubspec.yaml`
- Switching branches (Git)
- Updating Flutter version
- Getting weird build errors

### 2. Regular Maintenance
```bash
# Weekly maintenance
flutter clean
flutter pub get
flutter pub upgrade --major-versions
```

### 3. Avoid:
- ❌ Manual editing files di `.dart_tool/`
- ❌ Stopping build mid-process (Ctrl+C)
- ❌ Running multiple builds simultaneously

---

## 🚨 Emergency Nuclear Option

Jika semua cara di atas gagal:

### Complete Reset
```bash
# 1. Backup your code
git status
git commit -am "Backup before clean"

# 2. Delete EVERYTHING except source code
rmdir /s /q .dart_tool
rmdir /s /q build
rmdir /s /q android\.gradle
rmdir /s /q android\app\build
rmdir /s /q .gradle
del /f /q pubspec.lock

# 3. Reset Flutter
flutter clean
flutter pub cache repair

# 4. Rebuild
flutter pub get
flutter build apk --debug
```

---

## 📊 Verification Checklist

After fixing, verify:

- [ ] `flutter clean` runs without error
- [ ] `flutter pub get` completes successfully
- [ ] `flutter analyze` shows no errors
- [ ] `flutter build apk --debug` completes
- [ ] App runs on device/emulator

---

## 🆘 Still Having Issues?

### Check Logs
```bash
# Run with verbose logging
flutter run -v
```

### Common Issues:

**Issue 1: "Gradle build failed"**
```bash
cd android
.\gradlew clean
cd ..
flutter clean
flutter pub get
```

**Issue 2: "SDK not found"**
- Check `ANDROID_HOME` environment variable
- Verify Android SDK path in Android Studio

**Issue 3: "Execution failed for task"**
- Check `android/build.gradle` versions
- Ensure Gradle version compatible with Flutter

---

## 📝 Summary

**Root Cause**: Corrupted `.dart_tool` cache

**Solution**: 
1. Run `rebuild.bat` (easiest)
2. Or manually: `flutter clean` → delete caches → `flutter pub get`

**Prevention**: Always `flutter clean` after dependency changes

---

**Need Help?**
- Check Flutter logs: `flutter run -v`
- Check Gradle logs: `cd android && .\gradlew build --stacktrace`
- Search error on: https://github.com/flutter/flutter/issues

---

**Last Updated**: 2026-07-02
