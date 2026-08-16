<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Auth\Models\User;

// Verify all users' emails
$users = User::whereNull('email_verified_at')->get();
foreach ($users as $user) {
    $user->email_verified_at = now();
    $user->save();
    echo "Verified: {$user->name} ({$user->email})\n";
}
if ($users->isEmpty()) {
    echo "All users already verified.\n";
}

echo "\n=== EMAIL VERIFIED STATUS ===\n";
foreach (User::all() as $u) {
    echo "{$u->name}: " . ($u->hasVerifiedEmail() ? 'VERIFIED' : 'NOT VERIFIED') . "\n";
}
