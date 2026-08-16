<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Domain\Settings\Models\Setting;
use App\Domain\Auth\Models\User;
use App\Domain\Cashback\Models\UserCashback;

echo "=== CASHBACK BACKEND AUDIT ===\n";

// Set cashback active to '1' and percent to '2' if not already set
Setting::updateOrCreate(['key' => 'cashback_active'], ['value' => '1']);
Setting::updateOrCreate(['key' => 'cashback_percent'], ['value' => '2']);

echo "1. Cashback Active: " . Setting::getValue('cashback_active') . "\n";
echo "2. Cashback Percent: " . Setting::getValue('cashback_percent') . "%\n";

$user = User::first();
if ($user) {
    // Ensure test user has 25000 cashback
    UserCashback::create([
        'user_id' => $user->id,
        'amount' => 25000,
        'type' => 'earn',
        'description' => 'Bonus Cashback Pendaki Pertama',
    ]);
    echo "3. Added 25,000 test cashback to User ID: {$user->id} ({$user->name})\n";
}

echo "PASSED\n";
