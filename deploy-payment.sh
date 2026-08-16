#!/bin/bash
echo "Extracting deploy-payment.zip..."
unzip -o deploy-payment.zip
echo "Done. Running optimize:clear..."
php artisan optimize:clear
echo "Deploy selesai!"
