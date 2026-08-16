<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Settings\Models\Setting;

// 1. Isi dummy bank accounts untuk basecamps
$bc1 = \App\Domain\Basecamp\Models\Basecamp::find(1);
if ($bc1) {
    $bc1->bank_name = 'BCA';
    $bc1->account_number = '1234567890';
    $bc1->account_holder = 'Basecamp Cibodas Berkah';
    $bc1->save();
    echo "Basecamp Cibodas Berkah: BCA 1234567890 a.n. Basecamp Cibodas Berkah\n";
}

$bc2 = \App\Domain\Basecamp\Models\Basecamp::find(2);
if ($bc2) {
    $bc2->bank_name = 'BCA';
    $bc2->account_number = '0987654321';
    $bc2->account_holder = 'Basecamp Gunung Putri Asri';
    $bc2->save();
    echo "Basecamp Gunung Putri Asri: BCA 0987654321 a.n. Basecamp Gunung Putri Asri\n\n";
}

// 2. Isi payment settings umum
Setting::updateOrCreate(['key' => 'payment_deadline_hours'], ['value' => '24', 'group' => 'payment']);
Setting::updateOrCreate(['key' => 'bank_transfer_instructions'], ['value' => 'Silakan transfer ke rekening basecamp tujuan sesuai paket pendakian yang dipilih.', 'group' => 'payment']);
echo "payment_deadline_hours = 24\n";
echo "bank_transfer_instructions = OK\n\n";

// 3. Payment method toggles
$methods = [
    'payment_method_bank_transfer' => ['value' => '1', 'group' => 'payment'],
    'payment_method_midtrans' => ['value' => '1', 'group' => 'payment'],
];
foreach ($methods as $key => $data) {
    Setting::updateOrCreate(['key' => $key], $data);
    echo "{$key} = {$data['value']}\n";
}

echo "\n=== DONE ===\n";
echo "Sekarang super admin bisa on/off payment method via Admin → Settings\n";
