@echo off
echo Extract deploy-markup.zip ke folder Laravel...
powershell -Command "Expand-Archive -Path 'deploy-markup.zip' -DestinationPath '.' -Force"
echo Selesai! Jalankan optimize:clear...
php artisan optimize:clear
echo Done.
pause
