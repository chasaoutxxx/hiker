<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Settings\Models\Setting;

echo "=== ISI DEFAULT REKENING ADMIN (PaymentController) ===\n\n";

// BCA
Setting::updateOrCreate(['key' => 'payment_bca_active'], ['value' => '1', 'group' => 'payment']);
Setting::updateOrCreate(['key' => 'payment_bca_number'], ['value' => '894028374921', 'group' => 'payment']);
Setting::updateOrCreate(['key' => 'payment_bca_name'], ['value' => 'PT Gede Booking Indonesia', 'group' => 'payment']);
echo "BCA: 894028374921 a.n. PT Gede Booking Indonesia (aktif)\n";

// DANA
Setting::updateOrCreate(['key' => 'payment_dana_active'], ['value' => '0', 'group' => 'payment']);
Setting::updateOrCreate(['key' => 'payment_dana_number'], ['value' => '081234567890', 'group' => 'payment']);
Setting::updateOrCreate(['key' => 'payment_dana_name'], ['value' => 'Gede Booking', 'group' => 'payment']);
echo "DANA: 081234567890 a.n. Gede Booking (nonaktif)\n";

// GoPay
Setting::updateOrCreate(['key' => 'payment_gopay_active'], ['value' => '0', 'group' => 'payment']);
Setting::updateOrCreate(['key' => 'payment_gopay_number'], ['value' => '081234567890', 'group' => 'payment']);
Setting::updateOrCreate(['key' => 'payment_gopay_name'], ['value' => 'Gede Booking', 'group' => 'payment']);
echo "GoPay: 081234567890 a.n. Gede Booking (nonaktif)\n\n";

// iPaymu toggle
Setting::updateOrCreate(['key' => 'ipaymu_active'], ['value' => '1', 'group' => 'payment']);
Setting::updateOrCreate(['key' => 'ipaymu_is_production'], ['value' => '0', 'group' => 'payment']);
echo "iPaymu: aktif (sandbox)\n\n";

echo "=== VERIFIKASI API ===\n\n";
$url = 'http://100.113.128.16:8000/api/v1/payment-settings';
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
$resp = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode == 200) {
    $data = json_decode($resp, true);
    echo "HTTP $httpCode - OK\n";
    echo "Methods returned: " . count($data['data']['methods'] ?? []) . "\n";
    foreach ($data['data']['methods'] ?? [] as $m) {
        echo "  - {$m['type']}: {$m['label']} ({$m['number']})\n";
    }
} else {
    echo "HTTP $httpCode - ERROR\n$resp\n";
}

echo "\n=== DONE ===\n";
echo "Super admin bisa on/off metode bayar di: Admin Dashboard → Settings → Pembayaran & Administrasi\n";
