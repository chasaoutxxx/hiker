<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Domain\Booking\Models\Booking;
use App\Domain\Auth\Models\User;

echo "=== NOTIFICATIONS TABLE ===\n\n";
$total = DB::table('notifications')->count();
$oldest = DB::table('notifications')->min('created_at');
$newest = DB::table('notifications')->max('created_at');
$size = DB::select("SELECT ROUND(SUM(data_length + index_length) / 1024, 2) AS size_kb FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'notifications'")[0]->size_kb ?? 0;

echo "Total notifications: $total\n";
echo "Date range: $oldest → $newest\n";
echo "Table size: {$size} KB\n\n";

echo "=== NOTIFICATIONS PER TYPE ===\n\n";
$byType = DB::table('notifications')->select('type', DB::raw('COUNT(*) as count'))->groupBy('type')->get();
foreach ($byType as $t) {
    echo "  {$t->type}: {$t->count}\n";
}

echo "\n=== NOTIFICATIONS PER USER ===\n\n";
$byUser = DB::table('notifications')->select('notifiable_id', DB::raw('COUNT(*) as count'))->groupBy('notifiable_id')->orderBy('count', 'desc')->get();
foreach ($byUser as $u) {
    $user = User::find($u->notifiable_id);
    $name = $user ? $user->name : "User #{$u->notifiable_id}";
    echo "  {$name}: {$u->count}\n";
}

echo "\n=== BOOKINGS & USERS SIZE ===\n";
echo "Bookings: " . Booking::withTrashed()->count() . " (" . Booking::count() . " active)\n";
echo "Users: " . User::count() . "\n";

echo "\n=== PRUNE SETTINGS ===\n";
$pruneEnabled = \App\Domain\Settings\Models\Setting::getValue('booking_prune_schedule_enabled', '0');
$pruneMonths = \App\Domain\Settings\Models\Setting::getValue('booking_prune_months', '12');
echo "booking_prune_schedule_enabled: {$pruneEnabled}\n";
echo "booking_prune_months: {$pruneMonths}\n";
echo "Notification retention: NONE (no auto-prune)\n";
