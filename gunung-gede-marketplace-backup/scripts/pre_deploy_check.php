<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Domain\Settings\Models\Setting;

$errors = [];
$warnings = [];

echo "=== PRE-DEPLOYMENT CHECKLIST ===\n\n";

// 1. APP_ENV
$env = env('APP_ENV');
echo "[APP_ENV]     : $env " . ($env === 'production' ? '✅' : '❌ Should be production') . "\n";

// 2. APP_DEBUG
$debug = env('APP_DEBUG');
echo "[APP_DEBUG]   : " . ($debug ? 'true ❌ Should be false' : 'false ✅') . "\n";

// 3. APP_URL
$url = env('APP_URL');
echo "[APP_URL]     : $url\n";

// 4. SESSION_SECURE_COOKIE
$secure = env('SESSION_SECURE_COOKIE');
echo "[SESSION_SECURE_COOKIE]: " . ($secure ? 'true ✅' : 'false ❌') . "\n";

// 5. SESSION_ENCRYPT
$encrypt = env('SESSION_ENCRYPT');
echo "[SESSION_ENCRYPT]     : " . ($encrypt ? 'true ✅' : 'false ⚠️') . "\n";

// 6. DB connection test
try {
    DB::connection()->getPdo();
    $dbName = DB::connection()->getDatabaseName();
    echo "[DB]           : Connected to '$dbName' ✅\n";
} catch (\Exception $e) {
    $errors[] = "DB connection failed: " . $e->getMessage();
    echo "[DB]           : ❌ " . $e->getMessage() . "\n";
}

// 7. iPaymu keys
$ipaymuActive = Setting::getValue('ipaymu_active', '0') === '1';
$ipaymuProd = Setting::getValue('ipaymu_is_production', '0');
$ipaymuVa = Setting::getValue($ipaymuProd === '1' ? 'ipaymu_production_va' : 'ipaymu_sandbox_va', '');
echo "[iPaymu]       : active=" . ($ipaymuActive ? '✅ set' : '❌ empty');
echo " env=" . ($ipaymuProd === '1' ? 'production' : 'sandbox');
echo " va=" . (!empty($ipaymuVa) ? '✅ set' : '❌ empty') . "\n";

// 8. Fonnte/WhatsApp token
$waToken = Setting::getValue('whatsapp_api_token', '');
echo "[WA Token]     : " . ($waToken === 'YOUR_FONNTE_TOKEN_HERE' ? '❌ Placeholder!' : (!empty($waToken) ? '✅ set' : '❌ empty')) . "\n";

// 9. reCAPTCHA
$recaptchaSite = env('RECAPTCHA_SITE_KEY');
$recaptchaSecret = env('RECAPTCHA_SECRET_KEY');
echo "[reCAPTCHA]    : site_key=" . (!empty($recaptchaSite) ? '✅ set' : '⚪ not set');
echo " secret_key=" . (!empty($recaptchaSecret) ? '✅ set' : '⚪ not set') . "\n";

// 10. Email config
$mailHost = env('MAIL_HOST');
$mailUser = env('MAIL_USERNAME');
echo "[Email]        : host=" . (!empty($mailHost) ? '✅ set' : '❌ empty');
echo " user=" . (!empty($mailUser) ? '✅ set' : '❌ empty') . "\n";

// 11. Firebase credentials
$fcmPath = env('FIREBASE_CREDENTIALS', 'storage/app/firebase/firebase_credentials.json');
$fcmFull = storage_path('app/firebase/firebase_credentials.json');
echo "[Firebase]     : path=$fcmPath " . (file_exists($fcmFull) ? '✅ file exists' : '❌ file not found') . "\n";

// 12. Admin allowed IPs
$adminIps = env('ADMIN_ALLOWED_IPS');
echo "[Admin IPs]    : " . (!empty($adminIps) ? "✅ $adminIps" : '⚪ not set (any IP can access admin)') . "\n";

// 13. Telegram
$tgToken = Setting::getValue('telegram_bot_token', '');
$tgChat = Setting::getValue('telegram_chat_id', '');
echo "[Telegram]     : token=" . (!empty($tgToken) ? '✅ set' : '❌ empty');
echo " chat_id=" . (!empty($tgChat) ? '✅ set' : '❌ empty') . "\n";

// 14. Google Auth
$gClientId = Setting::getValue('google_client_id', '');
$gClientSecret = Setting::getValue('google_client_secret', '');
echo "[Google Auth]  : client_id=" . (!empty($gClientId) ? '✅ set' : '❌ empty');
echo " secret=" . (!empty($gClientSecret) ? '✅ set' : '❌ empty') . "\n";

// 15. Queue
$queue = env('QUEUE_CONNECTION');
echo "[Queue]        : $queue\n";

// 16. Pusher (if used)
$pusherAppId = Setting::getValue('pusher_app_id', '');
echo "[Pusher]       : app_id=" . (!empty($pusherAppId) ? '✅ set' : '⚪ not set') . "\n";

// 17. CORS config (check if API allows all origins)
echo "\n--- CORS ---\n";
$corsPath = config_path('cors.php');
if (file_exists($corsPath)) {
    $cors = include $corsPath;
    $origins = $cors['allowed_origins'] ?? [];
    echo "Allowed origins: " . (count($origins) === 1 && $origins[0] === '*' ? '❌ ALL origins (wildcard)' : (count($origins) > 0 ? '✅ specific origins' : '⚠️ empty'));
    if (count($origins) > 0 && $origins[0] !== '*') echo ': ' . implode(', ', $origins);
    echo "\n";
}

// 18. Check for .env differences
echo "\n--- .env vs .env.example ---\n";
$envPath = base_path('.env');
$envExamplePath = base_path('.env.example');
if (file_exists($envExamplePath)) {
    $envKeys = [];
    $exampleKeys = [];
    $lines = file($envPath);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        $key = explode('=', $line, 2)[0];
        $envKeys[$key] = true;
    }
    $lines = file($envExamplePath);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        $key = explode('=', $line, 2)[0];
        $exampleKeys[$key] = true;
    }
    $missing = array_diff_key($exampleKeys, $envKeys);
    $extra = array_diff_key($envKeys, $exampleKeys);
    if (count($missing) > 0) {
        echo "Keys in .env.example but NOT in .env: ❌\n";
        foreach ($missing as $k => $v) echo "  - $k\n";
    } else {
        echo "All .env.example keys exist in .env ✅\n";
    }
}

// 19. Summary
echo "\n========================================\n";
echo "ISSUES TO FIX BEFORE CLOUD UPLOAD:\n";
echo "========================================\n";

$fixes = [];

if ($env !== 'production') $fixes[] = "Set APP_ENV=production";
if ($debug) $fixes[] = "Set APP_DEBUG=false";
if (empty($midServer) || empty($midClient)) $fixes[] = "Isi Midtrans keys (server_key, client_key, merchant_id)";
if ($waToken === 'YOUR_FONNTE_TOKEN_HERE' || empty($waToken)) $fixes[] = "Isi WHATSAPP API TOKEN (Fonnte) — ganti placeholder atau isi yang kosong";
if (empty($mailHost) || empty($mailUser)) $fixes[] = "Isi SMTP credentials (MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD)";
if (!file_exists($fcmFull)) $fixes[] = "Upload Firebase credentials JSON ke storage/app/firebase/";
if (empty($tgToken) || empty($tgChat)) $fixes[] = "Isi Telegram bot token & chat ID (notifikasi admin)";
if (empty($pusherAppId)) $fixes[] = "Isi Pusher credentials (realtime notif) atau nonaktifkan";
if (count($fixes) === 0) $fixes[] = "✅ TIDAK ADA — semua aman!";

foreach ($fixes as $i => $f) {
    echo ($i + 1) . ". $f\n";
}
