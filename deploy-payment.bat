@echo off
echo Extract deploy-payment.zip ke folder Laravel...
powershell -Command "Expand-Archive -Path 'deploy-payment.zip' -DestinationPath '.' -Force"
echo Selesai! Jalankan optimize:clear...
php artisan optimize:clear
echo Done.
pause
