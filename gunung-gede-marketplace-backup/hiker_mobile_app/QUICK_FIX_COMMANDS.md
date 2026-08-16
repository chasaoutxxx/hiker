# 🚀 Quick Fix Commands - Copy & Paste

## Windows PowerShell

Buka PowerShell di folder `hiker_mobile_app` dan jalankan command berikut **satu per satu**:

---

### ✅ Step 1: Clean Cache (Already Done!)
Cache sudah dibersihkan otomatis. Skip langkah ini.

---

### ✅ Step 2: Get Dependencies

Copy dan paste command ini:

```powershell
flutter pub get
```

Tunggu sampai selesai. Output yang diharapkan:
```
Resolving dependencies...
Got dependencies!
```

---

### ✅ Step 3: Verify No Errors

Copy dan paste command ini:

```powershell
flutter analyze
```

Expected output:
```
Analyzing hiker_mobile_app...
No issues found!
```

Jika ada errors, check pesan errornya.

---

### ✅ Step 4: Build APK

Copy dan paste command ini:

```powershell
flutter build apk --debug
```

Atau untuk run langsung di device:

```powershell
flutter run
```

---

## ⚡ All Commands in One (Copy All)

Jika ingin run semua sekaligus, copy command ini:

```powershell
flutter pub get ; flutter analyze ; Write-Host "Ready to build!"
```

---

## 🎯 Expected Results

### After `flutter pub get`:
```
Resolving dependencies...
+ cached_network_image 3.3.1
+ flutter 0.0.0 from sdk flutter
+ provider 6.1.1
...
Got dependencies!
```

### After `flutter analyze`:
```
Analyzing hiker_mobile_app...

  info • Don't import implementation files from another package •
         lib/... • implementation_imports

1 issue found. (ran in 2.1s)
```

Warnings OK, yang penting tidak ada **errors**.

### After `flutter build apk --debug`:
```
Building with sound null safety
...
✓ Built build/app/outputs/flutter-apk/app-debug.apk (XX.XMB)
```

---

## 🆘 If Errors Occur

### Error: "Flutter command not found"
```powershell
# Check Flutter installation
flutter --version

# If not found, add Flutter to PATH or use full path:
C:\Users\Andi\flutter\bin\flutter.bat pub get
```

### Error: "SDK location not found"
```powershell
# Check android SDK
cd android
.\gradlew --version
cd ..
```

### Error: Still "Invalid depfile"
```powershell
# Nuclear option - delete everything
Remove-Item -Recurse -Force build,.dart_tool,android\.gradle -ErrorAction SilentlyContinue
flutter clean
flutter pub get
```

---

## ✅ Verification Checklist

After running commands, verify:

- [ ] `flutter pub get` completed without errors
- [ ] `flutter analyze` found no critical errors
- [ ] `flutter build apk --debug` completed successfully
- [ ] APK file created in `build/app/outputs/flutter-apk/`

---

## 🎉 Success!

Jika semua command berhasil:
1. ✅ Build cache cleaned
2. ✅ Dependencies installed
3. ✅ No critical errors
4. ✅ Ready to build & run!

---

## 📱 Run on Device

```powershell
# Check connected devices
flutter devices

# Run on connected device
flutter run

# Or run in release mode
flutter run --release
```

---

**Need the BAT file approach instead?**

Run ini di Command Prompt (CMD) - bukan PowerShell:
```cmd
cd hiker_mobile_app
.\clean_build.bat
flutter pub get
flutter run
```

---

**Last Updated**: 2026-07-02
