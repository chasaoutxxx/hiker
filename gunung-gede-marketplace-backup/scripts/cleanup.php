<?php
/**
 * Cleanup database untuk fresh deploy cloud
 * Keep: user ID 1,2,3,4 . Hapus semua booking + user lain
 * Jalankan: php scripts/cleanup.php
 */
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Domain\Auth\Models\User;

echo "=== CLEANUP DATABASE ===\n\n";

DB::statement('SET FOREIGN_KEY_CHECKS=0');

$tables = [
    'reviews', 'tickets', 'booking_rentals', 'booking_members',
    'payments', 'bookings', 'notifications', 'wishlists',
    'personal_access_tokens', 'activity_log',
];
foreach ($tables as $table) {
    $count = DB::table($table)->count();
    DB::table($table)->delete();
    echo str_pad($table, 30) . $count . " deleted\n";
}

DB::table('quotas')->update(['quota_used' => 0]);
echo str_pad('quotas (reset)', 30) . "OK\n";

$kept = [1, 2, 3, 4];
$deleted = User::whereNotIn('id', $kept)->delete();
echo str_pad('users (extra)', 30) . $deleted . " deleted\n";

DB::statement('SET FOREIGN_KEY_CHECKS=1');

echo "\n=== SELESAI ===\n";
echo "Kept: Admin Gede, Basecamp Cibodas, Basecamp Putri, Rian Pendaki\n";
