# GEDEBOOKING

Platform marketplace pendakian Gunung Gede Pangrango. Booking basecamp, jalur, paket pendakian, pembayaran, dan e-tiket terintegrasi.

## Fitur

- Multi-role: Super Admin, Admin Basecamp, Pendaki
- Multi-step booking: Trail → Basecamp → Paket → Data Pendaki → Pembayaran → E-Tiket QR
- Dashboard user: statistik, filter/cari booking, detail booking, e-tiket, invoice, profil
- Dashboard partner basecamp: kelola pemesanan, paket, kuota, ulasan, pengaturan
- Dashboard admin: kelola basecamp, jalur, artikel, FAQ, banner, fasilitas, moderasi ulasan
- Upload gambar otomatis dikonversi ke WebP
- API REST v1 dengan Sanctum + dokumentasi Swagger
- Cetak E-Tiket PDF (DomPDF)
- Google OAuth login

## Teknologi

| Teknologi | Versi |
|-----------|-------|
| Laravel | 12.x |
| PHP | 8.2+ |
| Database | SQLite (dev) / MySQL (production) |
| Tailwind CSS | CDN |
| jQuery | CDN |
| DomPDF | ^3.1 |
| L5-Swagger | ^11.1 |
| Laravel Sanctum | ^4.2 |
| Intervention Image | ^1.5 |
| Spatie Activitylog | ^4.12 |

## Instalasi

```bash
# Clone repositori
git clone <repo-url>
cd gunung-gede-marketplace

# Install dependencies PHP
composer install

# Salin environment & generate key
cp .env.example .env
php artisan key:generate

# Konfigurasi database (SQLite default)
# Atur di .env: DB_CONNECTION=sqlite (default)
# Untuk MySQL, atur DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD

# Jalankan migrasi + seeder
php artisan migrate --seed

# Buat storage link
php artisan storage:link

# Generate Swagger docs
php artisan l5-swagger:generate

# Jalankan server development
php artisan serve
```

## Default Credentials (Seeded)

| Role | Email | Password |
|------|-------|----------|
| Super Admin | `superadmin@gede.com` | `password` |
| Admin Basecamp | `basecamp@gede.com` | `password` |
| Pendaki | `pendaki@gede.com` | `password` |

## Route Map

### Web Routes (`/`)

| Route | Deskripsi |
|-------|-----------|
| `/` | Beranda |
| `/trails` | Daftar jalur |
| `/trail/{slug}` | Detail jalur |
| `/basecamps` | Daftar basecamp |
| `/basecamp/{slug}` | Detail basecamp |
| `/articles` | Artikel & panduan |
| `/testimonials` | Testimoni |
| `/faq` | FAQ |
| `/login` / `/register` | Auth |
| `/dashboard` | Dashboard user |
| `/dashboard/profile` | Edit profil |
| `/dashboard/booking/{uuid}` | Detail booking |
| `/dashboard/ticket/{uuid}` | E-Tiket |
| `/dashboard/ticket/{uuid}/pdf` | Download PDF tiket |
| `/basecamp/dashboard` | Dashboard partner |
| `/admin/dashboard` | Dashboard admin |

### API Routes (`/api/v1`)

| Method | Endpoint | Auth | Deskripsi |
|--------|----------|------|-----------|
| POST | `/register` | - | Registrasi |
| POST | `/login` | - | Login |
| POST | `/logout` | Bearer | Logout |
| GET | `/profile` | Bearer | Profil user |
| GET | `/trails` | - | Daftar jalur |
| GET | `/trails/{slug}` | - | Detail jalur |
| GET | `/trails/difficulty/{level}` | - | Filter kesulitan |
| GET | `/basecamps` | - | Daftar basecamp |
| GET | `/basecamps/{slug}` | - | Detail basecamp |
| GET | `/basecamps/by-trail/{trailId}` | - | Basecamp per jalur |
| GET | `/basecamps/{basecampId}/reviews` | - | Ulasan basecamp |
| POST | `/bookings` | Bearer | Buat booking |
| GET | `/bookings` | Bearer | Daftar booking |
| GET | `/bookings/{uuid}` | Bearer | Detail booking |
| POST | `/bookings/{uuid}/cancel` | Bearer | Batal booking |
| GET | `/payments/{uuid}` | Bearer | Info pembayaran |
| POST | `/payments/{uuid}/simulate` | Bearer | Simulasi bayar |
| POST | `/reviews` | Bearer | Buat ulasan |
| GET | `/tickets/{uuid}` | Bearer | Detail tiket |
| GET | `/tickets/{uuid}/pdf` | Bearer | Download PDF |
| GET | `/articles` | - | Daftar artikel |
| GET | `/articles/{slug}` | - | Detail artikel |
| GET | `/documentation` | - | Swagger JSON |

> Dokumentasi Swagger UI: `/docs`

## Postman Collection

Import `postman_collection.json` ke Postman. Set variabel `base_url` dan `token` (isi dengan hasil login).

## Struktur Direktori

```
app/
├── Domain/
│   ├── Article/Models/
│   ├── Auth/Models/
│   ├── Banner/Models/
│   ├── Basecamp/Models/
│   ├── Booking/Models/
│   ├── FAQ/Models/
│   ├── Package/Models/
│   ├── Payment/Models/
│   ├── Review/Models/
│   ├── Settings/Models/
│   ├── Ticket/Models/
│   └── Trail/Models/
├── Helpers/
│   └── ImageHelper.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   ├── Api/
│   │   ├── Auth/
│   │   ├── Basecamp/
│   │   ├── Booking/
│   │   ├── Dashboard/
│   │   ├── Payment/
│   │   └── Public/
│   └── Middleware/
resources/views/
├── dashboard/
│   ├── admin/
│   ├── user/
│   └── basecamp/
├── layouts/
└── public/
routes/
├── web.php
└── api.php
```
