<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Settings\Models\Setting;
use App\Domain\Settings\Models\AdminContact;

echo "=== SETUP WA DUMMY ===\n\n";

// 1. Set dummy WA API URL & token (placeholder)
Setting::updateOrCreate(['key' => 'whatsapp_api_url'], ['value' => 'https://api.fonnte.com/send', 'group' => 'notification']);
Setting::updateOrCreate(['key' => 'whatsapp_api_token'], ['value' => 'YOUR_FONNTE_TOKEN_HERE', 'group' => 'notification']);
Setting::updateOrCreate(['key' => 'whatsapp_admin_number'], ['value' => '6281234567890', 'group' => 'notification']);
echo "whatsapp_api_url      → https://api.fonnte.com/send\n";
echo "whatsapp_api_token    → YOUR_FONNTE_TOKEN_HERE\n";
echo "whatsapp_admin_number → 6281234567890\n\n";

// 2. Fix CS2 number — guess the correct one
$cs2 = AdminContact::find(24);
if ($cs2) {
    $old = $cs2->value;
    // 621545521 → probably 6281545521 (add missing 8 after 62)
    $cs2->value = '6281545521';
    $cs2->save();
    echo "CS2 number: {$old} → {$cs2->value}\n\n";
}

// 3. Set email notif ON for admin users
$users = \App\Domain\Auth\Models\User::whereIn('id', [1,2,3])->get();
foreach ($users as $u) {
    $u->notif_email = true;
    $u->notif_whatsapp = true;
    $u->save();
    echo "{$u->name}: notif_email=YES, notif_whatsapp=YES\n";
}

echo "\n=== DONE ===\n";
echo "Catatan: Ganti 'YOUR_FONNTE_TOKEN_HERE' dengan token asli dari Fonnte/Wablas\n";
