# 📱 Akses Mobile via Tailscale - Panduan Lengkap

## ✅ Keuntungan Menggunakan Tailscale

- ✅ Tidak perlu WiFi yang sama
- ✅ Aman (encrypted VPN)
- ✅ Akses dari mana saja (internet)
- ✅ IP persistent (tidak berubah)
- ✅ Support hostname (lebih mudah diingat)

---

## 🚀 Cara Setup & Akses

### **Langkah 1: Pastikan Tailscale Aktif**

#### Di Laptop (Windows):
```
1. Buka Tailscale app
2. Pastikan status: "Connected"
3. Cek IP Tailscale (biasanya 100.x.x.x)
```

#### Di HP (Android/iOS):
```
1. Install Tailscale app (jika belum)
2. Login dengan akun yang sama
3. Toggle ON untuk connect
4. Pastikan status: "Connected"
```

---

### **Langkah 2: Cari Tailscale IP atau Hostname**

#### **Option A: Cek di Tailscale Admin Panel**
```
1. Buka: https://login.tailscale.com/admin/machines
2. Login dengan akun Tailscale
3. Cari laptop Anda di list
4. Copy IP atau hostname
   Contoh IP: 100.123.45.67
   Contoh hostname: my-laptop.tail123abc.ts.net
```

#### **Option B: Cek via Command (di Laptop)**
```bash
# PowerShell
tailscale status

# Output:
# 100.123.45.67  my-laptop         windows  -
```

#### **Option C: Cek via ipconfig (di Laptop)**
```bash
ipconfig

# Cari adapter "Tailscale"
# IPv4 Address: 100.123.45.67
```

---

### **Langkah 3: Jalankan Laravel Server**

#### **Option A: Pakai Batch File (RECOMMENDED)**
```bash
start-tailscale-server.bat
```

Script akan:
1. Auto-detect Tailscale IP
2. Clear Laravel cache
3. Check Tailscale status
4. Start server dengan host 0.0.0.0
5. Tampilkan URL untuk HP

#### **Option B: Manual**
```bash
# Terminal 1: Clear cache
php artisan view:clear
php artisan cache:clear

# Terminal 2: Start Laravel
php artisan serve --host=0.0.0.0 --port=8000

# Terminal 3: Start Vite (CSS)
npm run dev
```

---

### **Langkah 4: Akses dari HP**

#### **Option A: Pakai IP Tailscale**
```
Buka browser di HP:
http://100.123.45.67:8000

(Ganti IP sesuai Tailscale IP laptop Anda)
```

#### **Option B: Pakai Hostname Tailscale**
```
Buka browser di HP:
http://my-laptop.tail123abc.ts.net:8000

(Ganti hostname sesuai laptop Anda)
```

#### **Option C: Pakai MagicDNS Short Name**
```
Jika MagicDNS aktif:
http://my-laptop:8000
```

---

### **Langkah 5: Clear Cache di HP (Jika Tampilan Berantakan)**

#### **Chrome Mobile:**
```
1. Tap ⋮ (3 dots) → Settings
2. Privacy → Clear browsing data
3. Pilih: "Cached images and files"
4. Tap "Clear data"
5. Close tab, buka ulang
```

#### **Safari iOS:**
```
1. Settings → Safari
2. Clear History and Website Data
3. Confirm
4. Buka browser lagi
```

---

## 🔍 Troubleshooting

### Problem 1: "Cannot connect to server" di HP

**Kemungkinan:**
- ❌ Tailscale tidak aktif di HP
- ❌ Tailscale tidak aktif di laptop
- ❌ Firewall block port 8000

**Solusi:**
```
1. Cek Tailscale status di HP: "Connected"
2. Cek Tailscale status di laptop: "Connected"
3. Ping test dari HP:
   - Buka Termux/iSH (jika ada)
   - ping 100.123.45.67
   - Harus reply
4. Test akses simple:
   http://100.123.45.67:8000
```

**Allow Firewall (jika perlu):**
```powershell
# PowerShell (Run as Administrator)
New-NetFirewallRule -DisplayName "Laravel Dev Server" -Direction Inbound -LocalPort 8000 -Protocol TCP -Action Allow
```

---

### Problem 2: "Tampilan Berantakan" di HP

**Gejala:**
- Layout broken
- Element menumpuk
- Tidak ada warna/styling

**Penyebab:**
1. ❌ Vite tidak running
2. ❌ Cache browser HP lama
3. ❌ CSS tidak ter-compile

**Solusi:**
```bash
# 1. Pastikan Vite running
npm run dev

# 2. Clear Laravel cache
php artisan view:clear
php artisan cache:clear

# 3. Hard refresh di HP browser:
# - Close all tabs
# - Clear browser cache
# - Open URL again
```

---

### Problem 3: "Vite Assets 404"

**Gejala di Console (F12):**
```
GET http://localhost:5173/@vite/client 404
GET http://localhost:5173/resources/css/app.css 404
```

**Penyebab:**
- Browser HP mencoba akses Vite di localhost
- Harusnya akses via Tailscale IP

**Solusi - Build Production:**
```bash
# Stop Vite dev (Ctrl+C)
npm run build

# Assets akan di-compile ke public/build/
# Laravel akan serve dari public/ (tidak butuh Vite running)

# Restart server
php artisan serve --host=0.0.0.0
```

**Atau - Vite dengan Host 0.0.0.0:**
Edit `vite.config.js`:
```js
export default defineConfig({
    server: {
        host: '0.0.0.0',
        port: 5173,
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
```

Tapi **LEBIH MUDAH**: pakai `npm run build` saja untuk testing mobile!

---

### Problem 4: "Hostname tidak work"

**Gejala:**
```
http://my-laptop.tail123abc.ts.net:8000
→ DNS resolution failed
```

**Penyebab:**
- MagicDNS tidak aktif
- Hostname salah

**Solusi:**
```
1. Pakai IP saja (lebih reliable):
   http://100.123.45.67:8000

2. Atau aktifkan MagicDNS:
   https://login.tailscale.com/admin/dns
   → Enable MagicDNS
```

---

## 📋 Checklist Sebelum Testing

### Di Laptop:
- [ ] Tailscale app running & connected
- [ ] Tailscale IP tercatat (100.x.x.x)
- [ ] Laravel server running (`start-tailscale-server.bat`)
- [ ] **Production build** (`npm run build`) atau Vite dev (`npm run dev`)

### Di HP:
- [ ] Tailscale app installed & connected
- [ ] Browser cache cleared
- [ ] Test akses: `http://100.x.x.x:8000`

---

## 🎯 Recommended Workflow untuk Tailscale

### **Development (Fast Iteration):**
```bash
# Terminal 1
start-tailscale-server.bat

# Terminal 2
npm run dev

# Akses dari HP:
http://100.123.45.67:8000
```

**Problem**: Vite assets might not load via Tailscale

### **Testing (Stable, RECOMMENDED):**
```bash
# Terminal 1: Build CSS
npm run build

# Terminal 2: Start server
start-tailscale-server.bat

# Akses dari HP:
http://100.123.45.67:8000
```

**Benefit**: ✅ No Vite needed, assets served from `public/build/`

---

## 🚀 Quick Commands

### Start Server untuk Tailscale:
```bash
start-tailscale-server.bat
```

### Build CSS (Production):
```bash
npm run build
```

### Clear All Cache:
```bash
php artisan optimize:clear
```

### Check Tailscale Status:
```bash
tailscale status
```

### Check Tailscale IP:
```bash
tailscale ip -4
# Output: 100.123.45.67
```

---

## 📱 URL Examples

| Method | URL | Notes |
|--------|-----|-------|
| **Tailscale IP** | `http://100.123.45.67:8000` | ✅ Most reliable |
| **Hostname** | `http://my-laptop.tail123abc.ts.net:8000` | ⚠️ Requires MagicDNS |
| **Short name** | `http://my-laptop:8000` | ⚠️ MagicDNS + same tailnet |
| **Localhost** | `http://localhost:8000` | ❌ Only works on laptop |

**RECOMMENDATION**: Use Tailscale IP (`100.x.x.x`)

---

## ✅ Testing Checklist

### Halaman yang Harus Ditest di HP:

- [ ] **Homepage** - Layout responsive?
- [ ] **Login** - Form centered?
- [ ] **Register** - Multi-step work?
- [ ] **Trails** - Card list vertical?
- [ ] **Basecamps** - Grid 2 columns?
- [ ] **Basecamp Detail** - Image gallery swipeable?
- [ ] **Dashboard** - Sidebar hamburger?
- [ ] **Bottom Nav** - Fixed & visible?

### Mobile Elements:

- [ ] Navbar mobile terlihat
- [ ] Bottom navigation fixed
- [ ] Cards rounded 12px
- [ ] Buttons min 44px height
- [ ] Text readable (14px+)
- [ ] No horizontal scroll
- [ ] Touch targets adequate

---

## 🆘 Need Help?

Jika masih berantakan, berikan info:

1. **Screenshot** tampilan HP
2. **Browser console** error (jika bisa akses)
3. **URL** yang digunakan (IP atau hostname?)
4. **Tailscale status**: Connected? IP?
5. **Server status**: Laravel & Vite running?
6. **Build mode**: Dev (`npm run dev`) atau Production (`npm run build`)?

---

**Status**: ✅ Ready for Tailscale mobile testing!

**Recommended Flow**:
```bash
# 1. Build production assets (di laptop)
npm run build

# 2. Start server (di laptop)
start-tailscale-server.bat

# 3. Get Tailscale IP (di laptop)
tailscale status
# Example: 100.123.45.67

# 4. Access from phone (di HP)
http://100.123.45.67:8000

# 5. Clear browser cache (di HP)
# 6. Test all pages
```
