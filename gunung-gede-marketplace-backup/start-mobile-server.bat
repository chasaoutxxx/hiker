@echo off
cls
echo ========================================
echo   Mobile Testing Server - Gunung Gede
echo ========================================
echo.

echo [INFO] Mencari IP Address komputer...
echo.
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do (
    set IP=%%a
    set IP=!IP:~1!
    echo IP Address ditemukan: !IP!
)

echo.
echo ========================================
echo   CARA AKSES DARI HP:
echo ========================================
echo.
echo 1. Pastikan HP dan Laptop terhubung ke WiFi YANG SAMA
echo 2. Buka browser di HP (Chrome/Safari)
echo 3. Ketik URL berikut:
echo.
echo    http://%IP%:8000
echo.
echo ========================================
echo.

echo [1/3] Clearing Laravel cache...
php artisan view:clear
php artisan cache:clear
php artisan config:clear
echo.

echo [2/3] Starting Laravel server with host 0.0.0.0...
echo Server akan berjalan di:
echo   - Lokal: http://localhost:8000
echo   - Mobile: http://%IP%:8000
echo.
echo [INFO] Tekan Ctrl+C untuk stop server
echo ========================================
echo.

php artisan serve --host=0.0.0.0 --port=8000
