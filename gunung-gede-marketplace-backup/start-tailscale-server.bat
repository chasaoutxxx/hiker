@echo off
cls
echo ========================================
echo   Tailscale Mobile Testing - Gunung Gede
echo ========================================
echo.

echo [INFO] Mencari Tailscale IP Address...
echo.

REM Try to get Tailscale IP (usually starts with 100.x.x.x)
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"100."') do (
    set TAILSCALE_IP=%%a
    set TAILSCALE_IP=!TAILSCALE_IP:~1!
)

if defined TAILSCALE_IP (
    echo [SUCCESS] Tailscale IP ditemukan: %TAILSCALE_IP%
) else (
    echo [WARNING] Tailscale IP tidak ditemukan (100.x.x.x)
    echo [INFO] Mencoba menggunakan hostname Tailscale...
    echo.
    echo Silakan cek Tailscale hostname Anda di:
    echo https://login.tailscale.com/admin/machines
    echo.
    set /p TAILSCALE_IP="Masukkan Tailscale IP atau hostname laptop ini: "
)

echo.
echo ========================================
echo   CARA AKSES DARI HP (Tailscale):
echo ========================================
echo.
echo 1. Pastikan Tailscale aktif di HP dan Laptop
echo 2. Buka browser di HP (Chrome/Safari)
echo 3. Ketik URL berikut:
echo.
if defined TAILSCALE_IP (
    echo    http://%TAILSCALE_IP%:8000
) else (
    echo    http://[TAILSCALE-HOSTNAME]:8000
)
echo.
echo ATAU gunakan hostname Tailscale:
echo    http://[nama-laptop].your-tailnet.ts.net:8000
echo.
echo ========================================
echo.

echo [1/3] Clearing Laravel cache...
call php artisan view:clear 2>nul
call php artisan cache:clear 2>nul
call php artisan config:clear 2>nul
echo Cache cleared!
echo.

echo [2/3] Checking Tailscale status...
tailscale status 2>nul
if errorlevel 1 (
    echo [WARNING] Tailscale CLI tidak ditemukan atau tidak aktif
    echo [INFO] Pastikan Tailscale app sudah running
    echo.
)

echo [3/3] Starting Laravel server...
echo.
echo Server akan berjalan di:
echo   - Lokal: http://localhost:8000
if defined TAILSCALE_IP (
    echo   - Tailscale: http://%TAILSCALE_IP%:8000
)
echo.
echo [INFO] Buka Tailscale admin untuk lihat hostname:
echo https://login.tailscale.com/admin/machines
echo.
echo [INFO] Tekan Ctrl+C untuk stop server
echo ========================================
echo.

php artisan serve --host=0.0.0.0 --port=8000
