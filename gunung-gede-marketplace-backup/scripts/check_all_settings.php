<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Settings\Models\Setting;

echo "=== ALL SETTINGS ===\n\n";
$all = Setting::orderBy('key')->get();
foreach ($all as $s) {
    $val = $s->value;
    if ($val === '' || $val === null) $val = '(empty)';
    if (strlen($val) > 60) $val = substr($val, 0, 60) . '...';
    echo str_pad($s->key, 40) . "= {$val} (group: {$s->group})\n";
}

echo "\n=== CHECK IPAYMU ===\n";
foreach (['ipaymu_active', 'ipaymu_is_production', 'ipaymu_sandbox_va', 'ipaymu_production_va'] as $k) {
    $v = Setting::getValue($k, 'DEFAULT_NOT_SET');
    echo "$k = '$v'\n";
}
echo "(Gateway lain: DOKU/Duitku/Midtrans/DompetX telah dihapus dari aplikasi)\n";
