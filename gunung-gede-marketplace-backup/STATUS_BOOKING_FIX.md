# 🔍 Status Booking - Analisis & Penjelasan

## ✅ Status Booking yang Ada di System

Berdasarkan Model `Booking.php`, ada 8 status:

```php
const STATUS_PENDING = 'pending';                       // Belum bayar
const STATUS_MENUNGGU_KONFIRMASI = 'menunggu_konfirmasi'; // Upload bukti, tunggu konfirmasi
const STATUS_CONFIRMED = 'confirmed';                   // Dikonfirmasi (OLD, jarang dipakai)
const STATUS_LUNAS = 'lunas';                          // ✅ LUNAS (digunakan setelah konfirmasi)
const STATUS_CHECKED_IN = 'checked_in';                // Sudah check-in
const STATUS_COMPLETED = 'completed';                  // Selesai
const STATUS_DITOLAK = 'ditolak';                      // Pembayaran ditolak
const STATUS_CANCELLED = 'cancelled';                  // Dibatalkan
```

---

## 🎯 Alur Status Booking (Normal Flow)

### 1. **User Booking** → Status: `pending`
- User buat booking
- Belum upload bukti bayar
- Expired otomatis 24 jam jika tidak bayar

### 2. **User Upload Bukti** → Status: `menunggu_konfirmasi`
- User upload bukti transfer
- Menunggu admin konfirmasi

### 3. **Admin Konfirmasi** → Status: `lunas` ✅
- Admin klik "Konfirmasi Pembayaran"
- File: `PaymentController::confirmPayment()`
- Line 196: `'status' => 'lunas'`
- **E-Tiket diterbitkan otomatis**

### 4. **User Check-in** → Status: `checked_in`
- Admin scan QR code / manual check-in
- Tiket status: `active` → `checked_in`

### 5. **Selesai Pendakian** → Status: `completed`
- Semua tiket sudah check-in
- Booking otomatis jadi `completed`

---

## ❌ Alur Pembatalan/Penolakan

### A. **Admin Tolak Pembayaran** → Status: `ditolak`
- Admin klik "Tolak Pembayaran"
- File: `PaymentController::rejectPayment()`
- Line 341: `'status' => 'ditolak'`
- Kuota dikembalikan

### B. **User Cancel** → Status: `cancelled`
- User request cancel
- Refund diproses
- Kuota dikembalikan

---

## 🐛 MASALAH: "Sudah Konfirmasi tapi Jadi Batal"

### Kemungkinan Penyebab:

#### **Penyebab #1: Filter Status di Dashboard Admin Basecamp**

**Masalah:**
Dashboard admin basecamp mungkin **tidak menampilkan** booking dengan status `lunas`.

**Cek:**
```php
// Apakah filter hanya menampilkan 'confirmed'?
$bookings = Booking::where('status', 'confirmed')->get(); // ❌ SALAH

// Harusnya:
$bookings = Booking::whereIn('status', ['confirmed', 'lunas'])->get(); // ✅ BENAR
```

**File yang Perlu Dicek:**
- `app/Http/Controllers/Admin/Booking/BookingController.php`
- Views: `resources/views/dashboard/admin/bookings/*.blade.php`
- Views: `resources/views/dashboard/basecamp/bookings/*.blade.php`

---

#### **Penyebab #2: Tampilan Label Status**

**Masalah:**
Label status `lunas` ditampilkan sebagai "Batal" atau "Cancelled".

**Contoh di `dashboard/user/index.blade.php` line 250:**
```php
@if($booking->status === 'confirmed' || $booking->status === 'lunas')
    <span class="status-badge status-confirmed">Lunas</span>
```

**Cek di view admin basecamp:**
- Apakah ada check untuk `'lunas'`?
- Atau hanya check `'confirmed'` saja?

---

#### **Penyebab #3: Logic Salah saat Konfirmasi**

**Masalah:**
Ada bug di confirmPayment yang malah set status ke `cancelled`.

**Cek file:** `app/Http/Controllers/Payment/PaymentController.php` line 196

**Current code (BENAR):**
```php
$booking->update([
    'status' => 'lunas',  // ✅ CORRECT
    'confirmed_by' => Auth::id(),
    'confirmed_at' => now(),
]);
```

**Jika code ini:**
```php
$booking->update([
    'status' => 'cancelled',  // ❌ WRONG
]);
```
→ BUG! Harus diperbaiki.

---

#### **Penyebab #4: Multiple Admin Conflict**

**Scenario:**
- Admin A: Konfirmasi booking → status `lunas`
- Admin B: (tidak refresh) Tolak booking → status `ditolak`
- Result: Status jadi `ditolak` (override)

**Prevention:**
System sudah ada `Cache::lock()` untuk prevent ini, tapi perlu dicek apakah lock berfungsi.

---

## 🔍 Cara Debug Masalah

### Step 1: Cek Database Langsung

```sql
-- Cek booking yang bermasalah
SELECT 
    booking_code, 
    status, 
    confirmed_at, 
    cancelled_at,
    confirmed_by,
    cancelled_by,
    cancellation_reason
FROM bookings
WHERE booking_code = 'GGM-XXXXXX';
```

**Interpretasi:**
- `status = 'lunas'` + `confirmed_at` NOT NULL → **Sudah dikonfirmasi** ✅
- `status = 'ditolak'` + `cancelled_at` NOT NULL → **Ditolak** ❌
- `status = 'cancelled'` → **Dibatalkan** ❌

---

### Step 2: Cek Payment Record

```sql
-- Cek payment history booking
SELECT 
    id,
    booking_id,
    status,
    paid_at,
    created_at,
    updated_at
FROM payments
WHERE booking_id = (SELECT id FROM bookings WHERE booking_code = 'GGM-XXXXXX');
```

**Interpretasi:**
- `status = 'paid'` + `paid_at` NOT NULL → **Payment confirmed** ✅
- `status = 'failed'` → **Payment rejected** ❌
- `status = 'refunded'` → **Refunded** 💰

---

### Step 3: Cek Log Activity

```sql
-- Cek siapa yang update status
SELECT 
    booking_code,
    status,
    confirmed_by,
    confirmed_at,
    cancelled_by,
    cancelled_at,
    updated_by,
    updated_at
FROM bookings
WHERE booking_code = 'GGM-XXXXXX';
```

Cross-check dengan:
```sql
-- Cek user yang confirm/cancel
SELECT id, name, email FROM users WHERE id IN (confirmed_by, cancelled_by);
```

---

### Step 4: Cek Laravel Log

```bash
# Windows PowerShell
Get-Content storage/logs/laravel.log -Tail 100 | Select-String "payment|booking|confirm"
```

Cari error atau warning terkait booking.

---

## 🛠️ Fix yang Perlu Dilakukan

### Fix #1: Pastikan Filter Status Correct

**File:** `app/Http/Controllers/Admin/Booking/BookingController.php`

**Cek method `allBookings()` line 30:**
```php
if ($status = request('status')) {
    $query->where('status', $status);
}
```

**Tambahkan alias untuk backward compatibility:**
```php
if ($status = request('status')) {
    // Jika request 'confirmed', include 'lunas' juga
    if ($status === 'confirmed') {
        $query->whereIn('status', ['confirmed', 'lunas']);
    } else {
        $query->where('status', $status);
    }
}
```

---

### Fix #2: Update View untuk Tampilkan Label yang Benar

**File:** View di `resources/views/dashboard/admin/bookings/*.blade.php`

**Pastikan:**
```php
@if($booking->status === 'confirmed' || $booking->status === 'lunas')
    <span class="status-badge status-confirmed">✅ Lunas</span>
@elseif($booking->status === 'pending')
    <span class="status-badge status-pending">⏳ Pending</span>
@elseif($booking->status === 'menunggu_konfirmasi')
    <span class="status-badge status-waiting">⏰ Menunggu Konfirmasi</span>
@elseif($booking->status === 'completed')
    <span class="status-badge status-completed">✔ Selesai</span>
@elseif($booking->status === 'ditolak')
    <span class="status-badge status-cancelled">❌ Ditolak</span>
@elseif($booking->status === 'cancelled')
    <span class="status-badge status-cancelled">🚫 Batal</span>
@else
    <span class="status-badge">{{ $booking->status }}</span>
@endif
```

---

### Fix #3: Add Status Enum Helper

**File:** `app/Domain/Booking/Enums/BookingStatus.php`

**Tambahkan method untuk label dan warna:**
```php
public function label(): string
{
    return match($this) {
        self::PENDING => 'Pending',
        self::MENUNGGU_KONFIRMASI => 'Menunggu Konfirmasi',
        self::CONFIRMED => 'Lunas',
        self::LUNAS => 'Lunas',
        self::CHECKED_IN => 'Check-in',
        self::COMPLETED => 'Selesai',
        self::DITOLAK => 'Ditolak',
        self::CANCELLED => 'Batal',
    };
}

public function color(): string
{
    return match($this) {
        self::PENDING => 'warning',
        self::MENUNGGU_KONFIRMASI => 'info',
        self::CONFIRMED, self::LUNAS => 'success',
        self::CHECKED_IN => 'primary',
        self::COMPLETED => 'success',
        self::DITOLAK, self::CANCELLED => 'danger',
    };
}
```

---

## 📊 Checklist Investigasi

### Untuk Admin:

- [ ] **Cek database** - Status booking di `bookings` table
- [ ] **Cek payment** - Status di `payments` table
- [ ] **Cek log** - `storage/logs/laravel.log`
- [ ] **Cek siapa** - `confirmed_by` dan `cancelled_by` di booking
- [ ] **Cek timeline** - `confirmed_at` vs `cancelled_at`

### Untuk Developer:

- [ ] **Filter status** - Pastikan include `'lunas'` dan `'confirmed'`
- [ ] **View labels** - Tampilkan label yang benar
- [ ] **Test flow** - Konfirmasi → Cek status → Verify view
- [ ] **Add logging** - Log setiap status change

---

## 🆘 Untuk Melaporkan Bug

Jika menemukan booking yang statusnya "aneh", berikan info:

1. **Booking Code**: GGM-XXXXXX
2. **Expected Status**: Lunas
3. **Actual Status yang Terlihat**: Batal/Cancelled
4. **Screenshot**: Dashboard admin basecamp
5. **Database Query Result**:
   ```sql
   SELECT * FROM bookings WHERE booking_code = 'GGM-XXXXXX';
   ```

---

## ✅ Kesimpulan

**Status `lunas` = Status `confirmed`** (sama-sama sudah bayar)

**Perbedaan:**
- `confirmed`: Jarang dipakai (legacy)
- `lunas`: ✅ **Digunakan sekarang** (setelah konfirmasi payment)

**Best Practice:**
Dimana pun ada check untuk `'confirmed'`, **SELALU include `'lunas'` juga**:
```php
whereIn('status', ['confirmed', 'lunas'])
```

---

**Last Updated**: 2026-07-25
**File**: STATUS_BOOKING_FIX.md
