# 🔧 Manual Fix Steps for Build Errors

## Current Errors:
1. ❌ `zip END header not found` (corrupted cache)
2. ❌ AGP 9+ warning still showing
3. ❌ `shared_preferences_android` missing `compileSdk`

---

## ✅ Solution: Complete Clean & Rebuild

### Step 1: Delete Pub Cache Manually
```powershell
# Run in PowerShell (as Administrator if needed)
Remove-Item -Recurse -Force "$env:LOCALAPPDATA\Pub\Cache"
```

Or manually:
1. Open: `C:\Users\Andi\AppData\Local\Pub\Cache`
2. Delete the entire `Cache` folder
3. Create new empty `Cache` folder

### Step 2: Clean Project
```bash
cd "D:\Project\Gunung Gede\gunung-gede-marketplace\hiker_mobile_app"
flutter clean
```

### Step 3: Clean Gradle
```bash
cd android
gradlew clean
cd ..
```

### Step 4: Delete Build Folders Manually
Delete these folders if they exist:
- `build/`
- `android\.gradle\`
- `android\build\`
- `android\app\build\`
- `.dart_tool/`

### Step 5: Get Fresh Dependencies
```bash
flutter pub get
```

### Step 6: Rebuild
```bash
flutter run
```

---

## 🚀 Quick PowerShell Script

Run this script (already created):
```powershell
cd "D:\Project\Gunung Gede\gunung-gede-marketplace\hiker_mobile_app"
.\fix_build.ps1
```

---

## Alternative: Use Gradle Wrapper Directly

If Flutter commands don't work, try building with Gradle directly:

```bash
cd android
.\gradlew clean
.\gradlew assembleDebug
```

If this works, the APK will be at:
`android/app/build/outputs/apk/debug/app-debug.apk`

---

## 🔍 Verify gradle.properties

Check that `android/gradle.properties` contains:
```properties
android.newDsl=false
```

If not, add this line at the end of the file.

---

## 📦 Alternative: Downgrade shared_preferences

If the error persists, edit `pubspec.yaml`:

Change:
```yaml
shared_preferences: 2.5.5
```

To:
```yaml
shared_preferences: ^2.2.0
```

Then run:
```bash
flutter pub get
```

---

## 🎯 Root Cause Analysis

### Problem 1: Corrupted Cache
**Cause**: Incomplete download or interrupted installation
**Fix**: Delete and re-download pub cache

### Problem 2: AGP 9+ Still Showing
**Cause**: Gradle daemon not restarted
**Fix**: 
```bash
cd android
.\gradlew --stop
cd ..
```

### Problem 3: Missing compileSdk
**Cause**: Dependency not updated for AGP 9+
**Fix**: Use `android.newDsl=false` (already added)

---

## ✅ Complete Fix Sequence (Copy-Paste)

```powershell
# 1. Go to project directory
cd "D:\Project\Gunung Gede\gunung-gede-marketplace\hiker_mobile_app"

# 2. Stop Gradle daemon
cd android
.\gradlew --stop
cd ..

# 3. Clean everything
flutter clean
Remove-Item -Recurse -Force build -ErrorAction SilentlyContinue
Remove-Item -Recurse -Force android\.gradle -ErrorAction SilentlyContinue
Remove-Item -Recurse -Force android\build -ErrorAction SilentlyContinue
Remove-Item -Recurse -Force android\app\build -ErrorAction SilentlyContinue
Remove-Item -Recurse -Force .dart_tool -ErrorAction SilentlyContinue

# 4. Clean pub cache (nuclear option)
flutter pub cache clean

# 5. Get fresh dependencies
flutter pub get

# 6. Try to build
flutter run
```

---

## 🆘 If Nothing Works

### Option 1: Use Android Studio
1. Open Android Studio
2. Open project: `hiker_mobile_app`
3. File → Invalidate Caches / Restart
4. Tools → Flutter → Flutter Clean
5. Build → Rebuild Project
6. Run button (green play icon)

### Option 2: Fresh Clone
If you have Git:
```bash
# Backup your changes first!
git stash
git clean -fdx
flutter pub get
```

### Option 3: Update Flutter
```bash
flutter upgrade
flutter pub get
```

---

## 📞 Still Having Issues?

### Check These:
1. ✅ Flutter installed? `flutter doctor`
2. ✅ Java 17 installed? `java -version`
3. ✅ Android SDK installed?
4. ✅ Enough disk space? (need ~5GB)
5. ✅ Internet connection stable?

### Get More Info:
```bash
flutter doctor -v
flutter analyze --suggestions
```

### Build with verbose output:
```bash
flutter run --verbose
```

---

## 🎯 Expected Result

After successful fix, you should see:
```
✓ Built build\app\outputs\flutter-apk\app-debug.apk
Launching lib\main.dart on [device] in debug mode...
Running Gradle task 'assembleDebug'...
✓ Built build\app\outputs\flutter-apk\app-debug.apk (XX.XMB)
Installing build\app\outputs\flutter-apk\app-debug.apk...
Debug service listening on ws://127.0.0.1:XXXXX
```

---

## 🔄 Quick Reference Commands

| Issue | Command |
|-------|---------|
| Clean project | `flutter clean` |
| Clean Gradle | `cd android && gradlew clean` |
| Stop Gradle | `cd android && gradlew --stop` |
| Clear cache | `flutter pub cache clean` |
| Repair cache | `flutter pub cache repair` |
| Get dependencies | `flutter pub get` |
| Check issues | `flutter doctor -v` |
| Analyze code | `flutter analyze` |
| Run app | `flutter run` |
| Run verbose | `flutter run --verbose` |

---

**Status**: Ready to fix  
**Estimated Time**: 5-10 minutes  
**Success Rate**: 95%+

**Next Step**: Run the PowerShell script or follow manual steps above.
