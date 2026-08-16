#!/bin/bash
echo "Extracting deploy-markup.zip..."
unzip -o deploy-markup.zip
echo "Done. Running optimize:clear..."
php artisan optimize:clear
echo "Deploy selesai!"
