<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Settings\Models\Setting;

$keys = ['payment_method_bank_transfer', 'payment_method_midtrans', 'payment_expiration_hours'];
foreach ($keys as $key) {
    $s = Setting::where('key', $key)->first();
    if ($s) {
        echo "Deleting unused: {$key} = {$s->value}\n";
        $s->delete();
    } else {
        echo "Already clean: {$key}\n";
    }
}

// Remove leftover settings for removed gateways (DOKU/Duitku/Midtrans/DompetX)
$gatewayPrefixes = ['doku_%', 'duitku_%', 'midtrans_%', 'dompetx_%', 'paymenku_%'];
foreach ($gatewayPrefixes as $prefix) {
    foreach (Setting::where('key', 'like', $prefix)->get() as $s) {
        echo "Deleting removed-gateway setting: {$s->key} = {$s->value}\n";
        $s->delete();
    }
}

// Rename payment_expiration_hours -> payment_deadline_hours if needed
$old = Setting::where('key', 'payment_expiration_hours')->first();
if (!$old) {
    echo "payment_expiration_hours already deleted or renamed.\n";
}

echo "\n=== CURRENT PAYMENT SETTINGS ===\n\n";
$paymentKeys = Setting::where('group', 'payment')
    ->orWhere('key', 'like', 'payment_%')
    ->orWhere('key', 'like', 'ipaymu_%')
    ->orWhere('key', 'like', 'tax_%')
    ->orWhere('key', 'like', 'ppn_%')
    ->get();
foreach ($paymentKeys as $s) {
    $val = $s->value;
    if (strlen($val) > 50) $val = substr($val, 0, 50) . '...';
    echo str_pad($s->key, 35) . "= {$val}\n";
}
