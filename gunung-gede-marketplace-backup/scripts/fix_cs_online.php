<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Settings\Models\AdminContact;

// Set is_cs_online = 1 untuk contact ID 1, 2, 24
$ids = [1, 2, 24];
foreach ($ids as $id) {
    $c = AdminContact::find($id);
    if ($c) {
        $old = $c->is_cs_online;
        $c->is_cs_online = true;
        $c->save();
        echo "Contact ID {$id} ({$c->label}): is_cs_online {$old} → 1\n";
    } else {
        echo "Contact ID {$id}: not found\n";
    }
}

echo "\nDone.\n";
