<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Settings\Models\Setting;

echo "=== SETTING CLOUD VARIABLES DI .env ===\n\n";
echo "Ubah di .env:\n";
echo "  DB_USERNAME=villapu3_gede\n";
echo "  DB_PASSWORD=CHANGE_ME\n";
echo "  (root/CHANGE_ME hanya untuk lokal)\n\n";

echo "=== CEK FILE YANG PERLU DI-COPY ===\n\n";

// Storage files
$storageFiles = [
    'storage/app/firebase/firebase_credentials.json',
    'storage/app/public/settings/',
    'storage/app/public/payment-proofs/',
    'storage/app/public/ktp-uploads/',
    'public/storage',
];

foreach ($storageFiles as $f) {
    $full = base_path($f);
    echo (file_exists($full) || is_dir($full)) ? "✅ $f\n" : "❌ $f not found\n";
}

echo "\n=== CEK SETTING TERAKHIR ===\n\n";
$settings = Setting::whereIn('key', [
    'ipaymu_active', 'ipaymu_is_production', 'ipaymu_sandbox_va', 'ipaymu_production_va',
    'whatsapp_api_token', 'telegram_bot_token', 'telegram_chat_id',
    'payment_deadline_hours', 'notification_prune_schedule_enabled',
    'booking_prune_schedule_enabled',
])->get();
foreach ($settings as $s) {
    $val = $s->value;
    if (strlen($val) > 40) $val = substr($val, 0, 40) . '...';
    if ($s->key === 'whatsapp_api_token' && $val === 'YOUR_FONNTE_TOKEN_HERE') $val .= ' ⚠️ PLACEHOLDER!';
    echo str_pad($s->key, 35) . "= $val\n";
}

echo "\n=== URUTAN DEPLOY KE CLOUD ===\n\n";
echo "1.  Export DB lokal:\n";
echo "    mysqldump -u root -pCHANGE_ME villapu3_gede > db_dump.sql\n\n";
echo "2.  Upload semua file (kecuali vendor, node_modules, .env):\n";
echo "    - Folder: app/, bootstrap/, config/, database/, public/, resources/, routes/, storage/, scripts/\n";
echo "    - File: artisan, composer.json, composer.lock, package.json\n\n";
echo "3.  Copy storage/\n";
echo "    - folder storage/app/public/settings/ (logo, gallery images)\n";
echo "    - file storage/app/firebase/firebase_credentials.json\n\n";
echo "4.  Setup .env di cloud:\n";
echo "    APP_ENV=production\n";
echo "    APP_DEBUG=false\n";
echo "    APP_URL=https://gedebooking.com\n";
echo "    DB_USERNAME=villapu3_gede\n";
echo "    DB_PASSWORD=CHANGE_ME\n";
echo "    DB_DATABASE=villapu3_gede\n\n";
echo "5.  Install dependencies:\n";
echo "    composer install --no-dev --optimize-autoloader\n";
echo "    npm install && npm run build\n\n";
echo "6.  Run:\n";
echo "    php artisan migrate --force\n";
echo "    php artisan storage:link\n";
echo "    php artisan optimize\n\n";
echo "7.  Set cron:\n";
echo "    * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1\n\n";
echo "8.  Set queue worker:\n";
echo "    php artisan queue:work database --daemon &\n\n";
echo "9.  Set permission:\n";
echo "    chmod -R 775 storage bootstrap/cache\n";
echo "    chmod -R 775 public/storage\n";
