# 🧪 Flutter Authentication Testing Guide

## Prerequisites

### 1. Environment Setup
Pastikan sudah terinstall:
- ✅ Flutter SDK (3.11.5+)
- ✅ Android Studio / VS Code
- ✅ Android Emulator atau iOS Simulator
- ✅ Physical device (optional, lebih baik untuk testing OTP)

### 2. Dependencies Check
```bash
cd hiker_mobile_app
flutter pub get
flutter doctor -v
```

### 3. Backend API Setup
Pastikan Laravel backend sudah running di:
- **Local**: http://localhost:8000
- **Production**: https://api.gedebooking.com

Check `.env` file untuk `API_BASE_URL`.

---

## 🚀 Running the App

### Option 1: Android Emulator
```bash
# Start emulator
flutter emulators --launch <emulator_id>

# Run app
flutter run
```

### Option 2: Physical Device
```bash
# List devices
flutter devices

# Run on specific device
flutter run -d <device_id>
```

### Option 3: Hot Reload Development
```bash
flutter run --hot
# Press 'r' for hot reload
# Press 'R' for hot restart
```

---

## 📋 Testing Checklist

### ✅ Test 1: Login Screen
**Location**: `lib/screens/login_screen.dart`

**Test Cases**:
- [ ] Screen loads with rounded card design
- [ ] Mountain background image visible
- [ ] "MASUK AKUN" header displayed
- [ ] Email field has proper icon and placeholder
- [ ] Password field has show/hide toggle
- [ ] "Lupa Kata Sandi?" link clickable
- [ ] "MASUK SEKARANG" button styled correctly
- [ ] Google Sign-In button with official branding
- [ ] "Belum punya akun? Daftar Sekarang" link works

**Validation Tests**:
```
Test 1.1: Empty email
- Leave email empty → tap login
- Expected: "Email wajib diisi"

Test 1.2: Invalid email format
- Enter "invalid-email"
- Expected: "Format email tidak valid"

Test 1.3: Empty password
- Enter valid email, leave password empty
- Expected: "Kata sandi wajib diisi"

Test 1.4: Valid credentials
- Enter: test@example.com / password123
- Expected: Loading spinner → Navigate to main screen
```

**UI/UX Checks**:
- [ ] Touch targets ≥44px (easy to tap)
- [ ] Loading spinner shows during API call
- [ ] Error messages in red color
- [ ] Success navigation smooth
- [ ] Keyboard dismisses on background tap

---

### ✅ Test 2: Register Screen
**Location**: `lib/screens/register_screen.dart`

**Test Cases**:
- [ ] "Gede Booking" logo displayed
- [ ] 5 form fields visible (Nama, Email, Phone, Password, Confirm)
- [ ] Terms checkbox functional
- [ ] "DAFTAR SEKARANG" button with arrow icon
- [ ] "Sudah punya akun? Masuk di sini" link works

**Validation Tests**:
```
Test 2.1: Empty name
- Leave name empty → submit
- Expected: "Nama harus diisi"

Test 2.2: Invalid email
- Enter "bad-email" 
- Expected: "Email tidak valid"

Test 2.3: Invalid phone
- Enter "123" (less than 9 digits)
- Expected: "Nomor telepon tidak valid"

Test 2.4: Short password
- Enter "12345" (less than 8 chars)
- Expected: "Kata sandi minimal 8 karakter"

Test 2.5: Password mismatch
- Password: "password123"
- Confirm: "password456"
- Expected: "Kata sandi tidak cocok"

Test 2.6: Terms not checked
- Fill all fields correctly
- Leave terms checkbox unchecked
- Expected: "Anda harus menyetujui Syarat & Ketentuan"

Test 2.7: Valid registration
- Fill all fields correctly
- Check terms checkbox
- Expected: Navigate to Verify Phone Screen
```

**Phone Field Tests**:
- [ ] Only digits allowed (no letters)
- [ ] Max 15 characters
- [ ] Format: 08xxxxxxxxxx

---

### ✅ Test 3: Verify Phone Screen (OTP)
**Location**: `lib/screens/verify_phone_screen.dart`

**Test Cases**:
- [ ] 6 OTP boxes displayed (50x50px each)
- [ ] Space between 3rd and 4th box
- [ ] Green checkmark icon visible
- [ ] "Verifikasi WhatsApp" title
- [ ] Email address displayed below title
- [ ] "VERIFIKASI" button
- [ ] "Kirim ulang kode OTP" link

**OTP Input Tests**:
```
Test 3.1: Auto-focus progression
- Enter digit in box 1
- Expected: Cursor moves to box 2 automatically
- Continue for all 6 boxes

Test 3.2: Backspace navigation
- Fill boxes 1-3
- Press backspace on box 3
- Expected: Cursor moves to box 2

Test 3.3: Auto-submit on last digit
- Enter all 6 digits
- Expected: Auto-submit without clicking verify button

Test 3.4: Invalid OTP
- Enter wrong OTP (e.g., 111111)
- Expected: Error message + all boxes cleared + focus on box 1

Test 3.5: Valid OTP
- Enter correct 6-digit OTP from WhatsApp
- Expected: Success message → Auto login → Main screen
```

**Resend OTP Tests**:
```
Test 3.6: Cooldown timer
- Click "Kirim ulang kode OTP"
- Expected: "Kirim ulang dalam 60 detik" countdown
- Wait 60 seconds
- Expected: Link becomes clickable again

Test 3.7: Resend functionality
- Wait for cooldown to end
- Click "Kirim ulang kode OTP"
- Expected: New OTP sent to WhatsApp + cooldown restarts
```

**UI/UX Checks**:
- [ ] OTP boxes have rounded corners (10px)
- [ ] Focus state shows primary green border
- [ ] Number keyboard opens automatically
- [ ] Loading spinner during verification
- [ ] Success animation on valid OTP

---

### ✅ Test 4: Forgot Password Screen (NEW!)
**Location**: `lib/screens/forgot_password_screen.dart`

**Test Cases - Step 1 (Email)**:
- [ ] Lock reset icon visible
- [ ] "Reset Kata Sandi" title
- [ ] Email field with autofocus
- [ ] "KIRIM KODE OTP" button
- [ ] "Kembali ke Login" link
- [ ] Back button in top navigation

**Step 1 Tests**:
```
Test 4.1: Empty email
- Leave email empty → submit
- Expected: "Email wajib diisi"

Test 4.2: Invalid email
- Enter "bad@email"
- Expected: "Format email tidak valid"

Test 4.3: Valid email (unregistered)
- Enter email not in database
- Expected: API error message

Test 4.4: Valid email (registered)
- Enter valid registered email
- Expected: Success → Navigate to Step 2 (OTP)
```

**Test Cases - Step 2 (OTP)**:
- [ ] Verified checkmark icon visible
- [ ] "Masukkan Kode OTP" title
- [ ] Email displayed below title
- [ ] 6 OTP boxes
- [ ] "VERIFIKASI" button
- [ ] Resend OTP with cooldown

**Step 2 Tests**:
```
Test 4.5: Invalid OTP
- Enter wrong 6-digit code
- Expected: Error + boxes cleared

Test 4.6: Valid OTP
- Enter correct OTP from WhatsApp
- Expected: Success → Navigate to Step 3 (New Password)

Test 4.7: Resend OTP
- Click "Kirim ulang kode OTP" after cooldown
- Expected: New OTP sent + cooldown restarts
```

**Test Cases - Step 3 (New Password)**:
- [ ] Green checkmark icon visible
- [ ] "Buat Kata Sandi Baru" title
- [ ] Password field with autofocus
- [ ] Confirm password field
- [ ] "RESET KATA SANDI" button with check icon

**Step 3 Tests**:
```
Test 4.8: Short password
- Enter "123" (less than 8 chars)
- Expected: "Kata sandi minimal 8 karakter"

Test 4.9: Password mismatch
- Password: "newpass123"
- Confirm: "newpass456"
- Expected: "Kata sandi tidak cocok"

Test 4.10: Valid password reset
- Enter matching passwords (≥8 chars)
- Expected: Success → Navigate to Login Screen
```

**Navigation Tests**:
```
Test 4.11: Back button (Step 2)
- On Step 2, press back button
- Expected: Return to Step 1

Test 4.12: Back button (Step 1)
- On Step 1, press back button
- Expected: Return to Login Screen
```

---

### ✅ Test 5: Google Sign-In
**Location**: `lib/screens/login_screen.dart`

**Test Cases**:
```
Test 5.1: Google button styling
- Check Google "G" logo rendered correctly
- Check "Masuk dengan Google" text
- Button has white background + gray border

Test 5.2: Account picker
- Click Google Sign-In button
- Expected: Google account picker dialog appears

Test 5.3: Successful sign-in
- Select Google account
- Expected: Loading → Auto login → Main screen

Test 5.4: Cancel sign-in
- Click Google button → cancel dialog
- Expected: Stay on login screen (no error)

Test 5.5: Network error
- Turn off internet → click Google button
- Expected: Error message displayed
```

---

## 🔍 Integration Testing

### Full Registration Flow
```
1. Open app → Navigate to Register
2. Fill form:
   - Nama: "Test User"
   - Email: "test@example.com"
   - Phone: "081234567890"
   - Password: "password123"
   - Confirm: "password123"
3. Check Terms checkbox
4. Click "DAFTAR SEKARANG"
5. Verify OTP screen appears
6. Check WhatsApp for OTP code
7. Enter 6-digit OTP
8. Verify auto-login to main screen
9. ✅ Registration Complete
```

### Full Forgot Password Flow
```
1. Open app → Click "Lupa Kata Sandi?"
2. Enter registered email
3. Click "KIRIM KODE OTP"
4. Check WhatsApp for OTP
5. Enter 6-digit OTP → Click "VERIFIKASI"
6. Enter new password (≥8 chars)
7. Confirm password (matching)
8. Click "RESET KATA SANDI"
9. Navigate back to Login
10. Login with new password
11. ✅ Password Reset Complete
```

### Login → Logout → Login
```
1. Login with email/password
2. Navigate to profile/settings
3. Click logout
4. Verify return to login screen
5. Login again
6. ✅ Session Management Working
```

---

## 🐛 Common Issues & Solutions

### Issue 1: "google_fonts" package error
**Error**: `Unable to load font`
**Solution**: 
```bash
flutter clean
flutter pub get
flutter run
```

### Issue 2: OTP not received on WhatsApp
**Causes**:
- Backend not configured for WhatsApp API
- Invalid phone number format
- Rate limiting (too many requests)

**Check**:
1. Backend logs: `tail -f storage/logs/laravel.log`
2. WhatsApp API credentials in `.env`
3. Phone number format: +62812xxxxx

### Issue 3: Google Sign-In not working
**Causes**:
- Missing `google-services.json` (Android)
- Wrong OAuth client ID
- SHA-1 fingerprint not added to Firebase

**Solution**:
1. Check Firebase Console → Authentication → Sign-in methods
2. Add SHA-1: `keytool -list -v -keystore ~/.android/debug.keystore`
3. Download updated `google-services.json`

### Issue 4: API connection failed
**Error**: "Tidak dapat terhubung ke server"
**Check**:
1. Backend running: `php artisan serve`
2. Correct API URL in `api_service.dart`
3. CORS enabled in backend
4. Network permissions in `AndroidManifest.xml`

### Issue 5: Touch targets too small
**Issue**: Hard to tap buttons on physical device
**Check**:
- All buttons use `AppSizes.minTouchTarget` (44px)
- OTP boxes are 50x50px
- Text buttons wrapped in 44px touch area

---

## 📊 Performance Testing

### App Startup Time
```
Test: Cold start
1. Force close app
2. Launch app
3. Measure time to login screen
Target: < 3 seconds
```

### API Response Time
```
Test: Login API
1. Enter credentials
2. Click login
3. Measure time to main screen
Target: < 2 seconds (with good network)
```

### Memory Usage
```
Test: Navigate through all screens
1. Login → Register → Forgot Password → back
2. Check memory usage in DevTools
Target: < 100MB
```

---

## 📸 Screenshot Testing

Take screenshots for documentation:
- [ ] Login Screen (empty state)
- [ ] Login Screen (with errors)
- [ ] Register Screen (all fields filled)
- [ ] Verify Phone (6 OTP boxes)
- [ ] Forgot Password Step 1
- [ ] Forgot Password Step 2
- [ ] Forgot Password Step 3
- [ ] Google Sign-In dialog

---

## ✅ Accessibility Testing

### Screen Reader (TalkBack/VoiceOver)
- [ ] Enable screen reader
- [ ] Navigate through login form
- [ ] Verify labels are readable
- [ ] Check button descriptions

### Touch Targets
- [ ] All buttons ≥44px
- [ ] Easy to tap without mis-taps
- [ ] No overlapping touch areas

### Color Contrast
- [ ] Primary green (#012D1D) on white: ✅ WCAG AAA
- [ ] Error red (#EF4444) on white: ✅ WCAG AA
- [ ] Text readable in all states

---

## 🎯 Testing Status Tracker

| Feature | Status | Notes |
|---------|--------|-------|
| Login Screen UI | ⏳ Pending |  |
| Login Validation | ⏳ Pending |  |
| Register Screen UI | ⏳ Pending |  |
| Register Validation | ⏳ Pending |  |
| OTP 6-digit boxes | ⏳ Pending |  |
| OTP auto-focus | ⏳ Pending |  |
| OTP resend | ⏳ Pending |  |
| Forgot Password Step 1 | ⏳ Pending |  |
| Forgot Password Step 2 | ⏳ Pending |  |
| Forgot Password Step 3 | ⏳ Pending |  |
| Google Sign-In | ⏳ Pending |  |
| Touch Targets (44px) | ⏳ Pending |  |
| Indonesian Messages | ⏳ Pending |  |
| Loading States | ⏳ Pending |  |
| Error Handling | ⏳ Pending |  |

Legend: ⏳ Pending | ✅ Pass | ❌ Fail | ⚠️ Issues

---

## 📝 Bug Report Template

```markdown
### Bug: [Title]
**Screen**: Login / Register / Verify Phone / Forgot Password
**Severity**: Critical / High / Medium / Low
**Device**: [Device name + OS version]
**Flutter Version**: 3.11.5

**Steps to Reproduce**:
1. 
2. 
3. 

**Expected Behavior**:


**Actual Behavior**:


**Screenshots**:
[Attach here]

**Logs**:
```
[Paste logs here]
```

**Fix Priority**: P0 / P1 / P2 / P3
```

---

## 🚀 Ready to Test!

### Quick Start Commands
```bash
# 1. Get dependencies
cd hiker_mobile_app
flutter pub get

# 2. Check environment
flutter doctor -v

# 3. Run on device
flutter run

# 4. Hot reload during development
# Press 'r' in terminal after code changes
```

### Testing Order
1. ✅ Start with **Login Screen** (most basic)
2. ✅ Then **Register Screen** (more complex)
3. ✅ Then **Verify Phone** (OTP boxes)
4. ✅ Then **Forgot Password** (3-step wizard)
5. ✅ Finally **Google Sign-In** (external dependency)

---

**Happy Testing! 🎉**

For issues or questions, refer to:
- `FLUTTER_AUTH_REDESIGN_SUMMARY.md` - Complete documentation
- `lib/screens/*.dart` - Source code
- Backend API logs - Laravel logs

**Status**: Ready for testing  
**Last Updated**: July 2, 2026
