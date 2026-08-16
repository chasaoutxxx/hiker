#!/bin/bash
# Deploy script — run AFTER uploading files to cloud server
# Usage: cd /home/villapu3/gedebooking && bash deploy.sh

set -e

PROJECT_DIR="/home/villapu3/gedebooking"

echo "=== 1. Rename .env ==="
cd $PROJECT_DIR
if [ -f ".env.cloud" ]; then
    mv .env.cloud .env
    echo "   .env.cloud → .env"
fi

echo "=== 2. Install dependencies ==="
composer install --no-dev --optimize-autoloader
npm install && npm run build

echo "=== 3. Clear old cache ==="
rm -rf storage/framework/cache/data/*
rm -rf storage/framework/sessions/*
rm -rf storage/framework/views/*
rm -rf storage/logs/*

echo "=== 4. Import database ==="
echo "   Import db_dump.sql via phpMyAdmin dulu, lalu:"
php artisan migrate --force

echo "=== 5. Storage ==="
php artisan storage:link
chmod -R 775 storage bootstrap/cache public/storage

echo "=== 6. Optimize ==="
php artisan optimize

echo "=== 7. Queue worker (jalankan manual sekali) ==="
echo "   nohup php artisan queue:work database > storage/logs/queue.log 2>&1 &"
echo ""
echo "   Untuk cek status queue:"
echo "   php artisan queue:monitor database"

echo ""
echo "=== 8. Cron job (tambah di cpanel cron) ==="
echo "   * * * * * /usr/local/bin/php $PROJECT_DIR/artisan schedule:run >> /dev/null 2>&1"
echo ""
echo "✅ Done! Visit https://gedebooking.com"
echo ""
echo "⚠️  Isi di Admin → Settings:"
echo "   - Google OAuth: client_id, client_secret, redirect"
echo "   - Midtrans: server_key, client_key, merchant_id, is_production=1"
echo "   - WhatsApp: api_url (https://api.fonnte.com/send), api_token, admin_number"
echo "   - Telegram: bot_token, chat_id"
echo "   - Pusher: app_id, app_key, app_secret, cluster"
echo "   - Firebase: activate, isi minimal 1 device token manual atau login lewat mobile"
echo ""
echo "⚠️  File kritis yang harus diupload manual:"
echo "   storage/app/firebase/firebase_credentials.json — dari Firebase Console"
