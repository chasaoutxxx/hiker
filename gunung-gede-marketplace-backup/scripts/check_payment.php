<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Settings\Models\Setting;

echo "=== PAYMENT SETTINGS ===\n\n";
$keys = [
    'ipaymu_active',
    'ipaymu_is_production',
    'ipaymu_sandbox_va',
    'ipaymu_production_va',
    'payment_deadline_hours',
    'bank_transfer_instructions',
    'tax_percent',
    'ppn_active',
    'ppn_percent',
];
foreach ($keys as $key) {
    $val = Setting::getValue($key, '(not set)');
    $display = $val;
    if (strlen($display) > 60) $display = substr($display, 0, 60) . '...';
    echo str_pad($key, 30) . $display . "\n";
}

echo "\n=== BANK ACCOUNTS (from basecamps) ===\n\n";
$basecamps = \App\Domain\Basecamp\Models\Basecamp::all();
foreach ($basecamps as $bc) {
    echo "--- {$bc->name} ---\n";
echo "bank_name:       " . ($bc->bank_name ?? '(not set)') . "\n";
echo "account_number:  " . ($bc->account_number ?? '(not set)') . "\n";
echo "account_holder:  " . ($bc->account_holder ?? '(not set)') . "\n\n";
}

echo "=== USER BANK ACCOUNTS ===\n\n";
$users = \App\Domain\Auth\Models\User::whereIn('id', [1,2,3,4])->get();
foreach ($users as $u) {
    echo $u->name . ":\n";
    echo "  bank_name:    " . ($u->bank_name ?? '(not set)') . "\n";
    echo "  bank_account: " . ($u->bank_account ?? '(not set)') . "\n";
    echo "  bank_holder:  " . ($u->bank_holder ?? '(not set)') . "\n\n";
}

echo "=== FLOW PEMBAYARAN ===\n\n";
echo "1. Booking dibuat → status 'pending'\n";
echo "2. Pendaki upload bukti bayar (POST /payments/{uuid}/upload-proof)\n";
echo "3. Admin lihat & konfirmasi (POST /booking/{uuid}/confirm)\n";
echo "4. Status booking → 'confirmed', ticket dibuat\n";
echo "5. Ada juga iPaymu (redirect/VA) untuk pembayaran online\n\n";

echo "=== IPAYMU STATUS ===\n\n";
$ipaymuActive = Setting::getValue('ipaymu_active', '0') === '1';
$ipaymuProd = Setting::getValue('ipaymu_is_production', '0');
$ipaymuVa = Setting::getValue($ipaymuProd === '1' ? 'ipaymu_production_va' : 'ipaymu_sandbox_va', '');
echo "iPaymu active:       " . ($ipaymuActive ? 'YES' : 'NO') . "\n";
echo "iPaymu production:   " . ($ipaymuProd === '1' ? 'YES (LIVE)' : 'NO (SANDBOX)') . "\n";
echo "iPaymu VA:           " . (empty($ipaymuVa) ? '(not set)' : $ipaymuVa) . "\n";
