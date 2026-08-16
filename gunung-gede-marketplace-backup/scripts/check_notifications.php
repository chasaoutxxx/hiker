<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Settings\Models\Setting;
use App\Domain\Auth\Models\User;
use App\Domain\Notification\Models\Notification;

echo "=== NOTIFICATION SETTINGS ===\n\n";

$keys = [
    'whatsapp_api_url',
    'whatsapp_api_token',
    'whatsapp_admin_number',
    'telegram_bot_token',
    'telegram_chat_id',
    'tax_percent',
    'ppn_active',
    'ppn_percent',
    'google_auth_active',
    'google_client_id',
    'google_client_secret',
    'google_redirect',
];
foreach ($keys as $key) {
    $val = Setting::getValue($key, '(not set)');
    $display = $val;
    if (strlen($display) > 60) $display = substr($display, 0, 60) . '...';
    echo str_pad($key, 30) . $display . "\n";
}

echo "\n=== ADMIN CONTACTS (WhatsApp CS) ===\n\n";
$contacts = \App\Domain\Settings\Models\AdminContact::all();
if ($contacts->isEmpty()) {
    echo "(no contacts)\n";
} else {
    foreach ($contacts as $c) {
        echo "ID:{$c->id} | type:{$c->type} | value:{$c->value} | label:{$c->label} | basecamp_id:{$c->basecamp_id} | is_active:{$c->is_active} | is_cs_online:{$c->is_cs_online}\n";
    }
}

echo "\n=== USER NOTIFICATION PREFS ===\n\n";
$users = User::whereIn('id', [1,2,3,4])->get();
foreach ($users as $u) {
    echo "{$u->name} ({$u->email})\n";
    echo "  notif_in_app: " . ($u->notif_in_app ? 'YES' : 'no') . "\n";
    echo "  notif_email:  " . ($u->notif_email ? 'YES' : 'no') . "\n";
    echo "  notif_whatsapp: " . ($u->notif_whatsapp ? 'YES' : 'no') . "\n";
    echo "  phone: {$u->phone}\n\n";
}

echo "=== NOTIFICATION TABLE ===\n\n";
$count = Notification::count();
echo "Total notifications in DB: {$count}\n";

echo "\n=== WHATSAPP ADMIN NUMBER (fallback) ===\n\n";
$waAdmin = Setting::getValue('whatsapp_admin_number', '(not set)');
echo "whatsapp_admin_number: {$waAdmin}\n";
