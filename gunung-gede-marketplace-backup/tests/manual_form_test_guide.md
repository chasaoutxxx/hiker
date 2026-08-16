# 🧪 Manual Form Testing Guide

## Quick Start

Untuk test semua form di aplikasi, ikuti checklist ini:

---

## 🔐 1. Authentication Forms Testing

### Test Login Form
**URL**: `http://localhost:8000/login`

**Test Cases**:
```
✓ Valid Login
  Email: admin@example.com
  Password: password
  Expected: Redirect to dashboard

✗ Invalid Email
  Email: invalid@test.com
  Password: password
  Expected: Error "Email tidak terdaftar"

✗ Wrong Password
  Email: admin@example.com
  Password: wrongpass
  Expected: Error "Password salah"

✗ Empty Fields
  Email: (empty)
  Password: (empty)
  Expected: Validation errors

✗ Invalid Email Format
  Email: notanemail
  Password: password
  Expected: "Email harus valid"
```

### Test Register Form
**URL**: `http://localhost:8000/register`

**Test Cases**:
```
✓ Valid Registration
  Name: Test User
  Email: test@example.com
  Password: password123
  Confirm: password123
  Expected: Account created, email sent

✗ Email Already Exists
  Email: admin@example.com
  Expected: "Email sudah terdaftar"

✗ Password Mismatch
  Password: password123
  Confirm: different123
  Expected: "Password tidak cocok"

✗ Weak Password
  Password: 123
  Expected: "Password minimal 8 karakter"
```

### Test Forgot Password
**URL**: `http://localhost:8000/forgot-password`

**Test Cases**:
```
✓ Valid Email
  Email: admin@example.com
  Expected: Reset link sent

✗ Email Not Found
  Email: notfound@test.com
  Expected: "Email tidak terdaftar"
```

---

## 🎫 2. Booking Forms Testing

### Test Checkout Form
**URL**: `http://localhost:8000/booking/checkout`

**Test Cases**:
```
✓ Complete Booking
  Trail: Gunung Gede via Cibodas
  Date: (tomorrow)
  Hikers: 2
  Names: [Fill all]
  Phone: 08123456789
  Expected: Booking created, redirect to payment

✗ Past Date
  Date: (yesterday)
  Expected: "Tanggal tidak valid"

✗ Invalid Phone
  Phone: 123
  Expected: "Nomor telepon tidak valid"

✗ Missing Required Fields
  Expected: Show all validation errors
```

---

## 👤 3. Admin Forms Testing

### Access Admin Panel
**URL**: `http://localhost:8000/admin/login`
**Credentials**: (use admin account)

### Test Create Basecamp
**URL**: `http://localhost:8000/admin/basecamps/create`

**Test Cases**:
```
✓ Valid Basecamp
  Name: Test Basecamp
  Email: basecamp@test.com
  Phone: 08123456789
  Address: Jl. Test No. 123
  Logo: (upload valid image)
  Expected: Basecamp created

✗ Invalid Email
  Email: notanemail
  Expected: Validation error

✗ Invalid Image
  Logo: (upload .txt file)
  Expected: "File harus berupa gambar"

✗ Duplicate Email
  Email: (existing email)
  Expected: "Email sudah digunakan"
```

### Test Create Article
**URL**: `http://localhost:8000/admin/articles/create`

**Test Cases**:
```
✓ Valid Article
  Title: Test Article
  Content: Lorem ipsum...
  Image: (upload jpg)
  Category: Tips
  Expected: Article created

✗ No Image
  (submit without image)
  Expected: Check if image required

✗ Large Image
  Image: (upload 10MB file)
  Expected: "Ukuran file terlalu besar"
```

### Test Create Banner
**URL**: `http://localhost:8000/admin/banners/create`

**Test Cases**:
```
✓ Valid Banner
  Title: Test Banner
  Link: https://test.com
  Image: (upload banner image)
  Expected: Banner created

✗ Invalid URL
  Link: notaurl
  Expected: "URL tidak valid"
```

### Test Create Coupon
**URL**: `http://localhost:8000/admin/coupons/create`

**Test Cases**:
```
✓ Valid Coupon
  Code: TEST2026
  Discount: 10%
  Valid From: (today)
  Valid Until: (next month)
  Expected: Coupon created

✗ Duplicate Code
  Code: (existing code)
  Expected: "Kode sudah digunakan"

✗ Invalid Date Range
  Valid From: (tomorrow)
  Valid Until: (today)
  Expected: "Tanggal tidak valid"
```

---

## 🏕️ 4. Basecamp Dashboard Testing

### Access Basecamp Panel
**URL**: `http://localhost:8000/basecamp/login`
**Credentials**: (use basecamp account)

### Test Confirm Booking
**URL**: `http://localhost:8000/basecamp/bookings`

**Test Cases**:
```
✓ Confirm Payment
  Select pending booking
  Click "Konfirmasi Pembayaran"
  Expected: Status changed to confirmed, ticket issued

⚠ Confirm with Alert
  Expected: JavaScript confirm dialog

✗ Already Confirmed
  Try to confirm again
  Expected: Error or disabled button
```

### Test Reject Booking
**Test Cases**:
```
✓ Reject with Reason
  Reason: "Bukti transfer tidak jelas"
  Expected: Booking rejected, notification sent

✗ Reject without Reason
  Expected: "Alasan harus diisi"
```

### Test Check-in Ticket
**Test Cases**:
```
✓ Valid Ticket Code
  Code: (scan QR or enter manually)
  Expected: Status changed to checked-in

✗ Invalid Code
  Code: INVALID123
  Expected: "Kode tiket tidak valid"

✗ Already Checked-in
  Code: (already used)
  Expected: "Tiket sudah check-in"
```

---

## 📋 Testing Checklist

### Before Testing
- [ ] Database seeded with test data
- [ ] Test email configured (Mailtrap/MailHog)
- [ ] Test payment gateway (if applicable)
- [ ] Admin account created
- [ ] Basecamp account created

### During Testing
- [ ] Test on Chrome
- [ ] Test on Firefox
- [ ] Test on mobile (responsive)
- [ ] Check console for JS errors
- [ ] Check network tab for failed requests
- [ ] Screenshot any errors

### After Testing
- [ ] Document all bugs found
- [ ] Prioritize issues (critical/major/minor)
- [ ] Create GitHub issues or tickets
- [ ] Share results with team

---

## 🐛 Bug Reporting Template

When you find a bug, report using this format:

```markdown
### Bug Title: [Short description]

**Priority**: Critical / Major / Minor

**Steps to Reproduce**:
1. Go to [URL]
2. Fill form with [data]
3. Click [button]
4. See error

**Expected Result**:
[What should happen]

**Actual Result**:
[What actually happens]

**Screenshot**:
[Attach screenshot]

**Browser**: Chrome 120 / Firefox 115 / etc.
**Device**: Desktop / Mobile

**Additional Notes**:
[Any other relevant information]
```

---

## 🎯 Priority Classification

**🔴 Critical** (Fix Immediately):
- Login/Register broken
- Checkout form not working
- Payment processing failed
- Data loss
- Security vulnerabilities

**🟠 Major** (Fix This Week):
- Validation not working
- File upload errors
- Email not sending
- Incorrect calculations
- Poor error messages

**🟡 Minor** (Fix When Possible):
- UI/UX issues
- Typos in error messages
- Missing help text
- Slow performance
- Mobile layout issues

---

## 📊 Testing Report Template

After completing tests, fill this:

```markdown
# Form Testing Report

**Date**: [Date]
**Tester**: [Your Name]
**Environment**: Local / Staging / Production

## Summary
- Total Forms Tested: X
- Passed: Y
- Failed: Z
- Skipped: W

## Critical Issues Found
1. [Issue description]
2. [Issue description]

## Major Issues Found
1. [Issue description]
2. [Issue description]

## Minor Issues Found
1. [Issue description]
2. [Issue description]

## Recommendations
- [Recommendation 1]
- [Recommendation 2]

## Next Steps
- [ ] Fix critical issues
- [ ] Retest failed forms
- [ ] Deploy to staging
```

---

**Good luck with testing!** 🚀

If you find any issues, document them clearly and we can fix them together.
