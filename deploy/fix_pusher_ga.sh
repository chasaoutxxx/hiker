#!/bin/bash
# =============================================================
# DEPLOY FIX — Pusher + Google Analytics
# =============================================================
echo "=== 1. Extract files ==="
unzip -o fix_pusher_ga.zip

echo "=== 2. Install/update packages ==="
composer install --no-dev

echo "=== 3. Clear cache ==="
php artisan config:clear
php artisan config:cache

echo ""
echo "=== DEPLOY SELESAI! ==="
echo ""
echo "File yang di-update:"
echo "  ├─ .env                    → (manual: tambah Pusher + GA config)"
echo "  ├─ app/Http/Controllers/Admin/AdminDashboardController.php"
echo "  │   → visitorStats pakai GA data (graceful fallback)"
echo "  ├─ config/analytics.php     → (baru) Konfig spatie/laravel-analytics"
echo "  ├─ resources/views/layouts/app.blade.php"
echo "  │   → Google Analytics gtag.js"
echo "  └─ resources/views/dashboard/admin/visitor-stats.blade.php"
echo "      → Halaman statistik + GA (top pages, referrers, country)"
echo ""
echo "YANG BELUM:"
echo "  - .env: tambah manual BROADCAST_CONNECTION=pusher + 4 PUSHER_*"
echo "  - .env: tambah MANUAL GOOGLE_ANALYTICS_ID + ANALYTICS_PROPERTY_ID"
echo "  - Upload service-account-credentials.json ke storage/app/analytics/"
