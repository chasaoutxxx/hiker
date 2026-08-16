#!/bin/bash
# Deploy perbaikan terbaru ke server
# Jalankan dari folder project di server

echo "=== Deploy Latest Backend Fixes ==="

# Upload zip dulu dari local:
# scp deploy-latest.zip user@server:/var/www/html/

# Ekstrak di server
echo "Extracting..."
unzip -o deploy-latest.zip -d /var/www/html/

# Clear cache
echo "Clearing cache..."
cd /var/www/html && php artisan optimize:clear

# Set cs_wa_number
echo "Setting cs_wa_number..."
php artisan tinker --execute="\App\Domain\Settings\Models\Setting::setValue('cs_wa_number', '62812XXXXXXX');"

echo "=== Done ==="
echo ""
echo "Jangan lupa:"
echo "1. Ganti 62812XXXXXXX dengan nomor WA CS yang benar"
echo "2. Test endpoint: GET /api/v1/trails/jalur-cibodas/points"
echo "3. Test endpoint: GET /api/v1/trails/jalur-cibodas/route"
