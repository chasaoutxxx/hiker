#!/bin/bash
# Deploy notifikasi + migration
echo "=== Extract files ==="
unzip -o deploy-notif.zip

echo "=== Run migration ==="
php artisan migrate

echo "=== Clear cache ==="
php artisan optimize:clear

echo "=== Selesai! ==="
echo "Notifikasi sudah aktif. Cek Flutter app."
