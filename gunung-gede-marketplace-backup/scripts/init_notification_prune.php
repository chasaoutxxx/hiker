<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Settings\Models\Setting;

Setting::updateOrCreate(['key' => 'notification_prune_schedule_enabled'], ['value' => '1', 'group' => 'notification']);
Setting::updateOrCreate(['key' => 'notification_retention_months'], ['value' => '6', 'group' => 'notification']);

echo "Notification prune settings initialized:\n";
echo "  notification_prune_schedule_enabled = 1\n";
echo "  notification_retention_months = 6\n";
