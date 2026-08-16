@echo off
echo ========================================
echo   Testing Desktop Gunung Gede Marketplace
echo ========================================
echo.

echo [1/4] Clearing Laravel cache...
php artisan view:clear
php artisan cache:clear
php artisan config:clear
echo.

echo [2/4] Checking routes...
php artisan route:list --name=home
php artisan route:list --name=cashback
echo.

echo [3/4] Opening browser for testing...
echo.
echo Buka halaman berikut di browser Anda:
echo   - Homepage: http://localhost/
echo   - Dashboard: http://localhost/dashboard
echo   - Login: http://localhost/login
echo.

echo [4/4] Petunjuk:
echo   1. Hard refresh browser: Ctrl+Shift+R
echo   2. Cek tampilan normal (tidak berantakan)
echo   3. Test modal cashback di dashboard
echo.

pause
