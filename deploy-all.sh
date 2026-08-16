#!/bin/bash
# =============================================================
# DEPLOY ALL FIXES — Google OAuth + Notifikasi + Booking Status
# =============================================================
echo "=== 1. Extract files ==="
unzip -o deploy-all.zip

echo "=== 2. Run new migrations ==="
php artisan migrate

echo "=== 3. Clear cache ==="
php artisan optimize:clear

echo ""
echo "=== DEPLOY SELESAI! ==="
echo ""
echo "File yang di-update:"
echo "  ├─ app/Http/Controllers/Api/AuthController.php"
echo "  │   → Google login: verify ID token + simpan google_id"
echo "  ├─ app/Http/Controllers/Api/NotificationController.php"
echo "  │   → API notifikasi (index, markRead, unreadCount)"
echo "  ├─ app/Http/Controllers/Api/PaymentController.php"
echo "  │   → Fix null safety payment settings"
echo "  ├─ app/Http/Controllers/Api/BookingController.php"
echo "  │   → (not in zip — already deployed?)"
echo "  ├─ app/Domain/Auth/Models/User.php"
echo "  │   → Added google_id to fillable"
echo "  ├─ app/Domain/Booking/Models/Booking.php"
echo "  │   → Added STATUS_LUNAS + STATUS_CHECKED_IN"
echo "  ├─ app/Helpers/NotificationHelper.php"
echo "  │   → Helper notifikasi (10+ event types)"
echo "  ├─ app/Domain/Notification/Notification.php"
echo "  │   → Model notifikasi"
echo "  ├─ app/Events/NotificationBroadcast.php"
echo "  │   → Pusher real-time broadcast"
echo "  ├─ app/Jobs/SendNotificationJob.php"
echo "  │   → Queue job notifikasi"
echo "  ├─ routes/api.php"
echo "  │   → Route notifikasi + payment-settings"
echo "  └─ database/migrations/"
echo "      → 3 migration baru (notif table, notif prefs, google_id)"
