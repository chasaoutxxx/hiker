<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Settings\Models\AdminContact;

echo "=== ADMIN CONTACTS ===\n\n";
$contacts = AdminContact::all();
foreach ($contacts as $c) {
    echo "ID: {$c->id}\n";
    echo "  label:        {$c->label}\n";
    echo "  value:        {$c->value}\n";
    echo "  type:         {$c->type}\n";
    echo "  is_active:    " . ($c->is_active ? 'true' : 'false') . "\n";
    echo "  is_cs_online: " . ($c->is_cs_online ? 'true' : 'false') . "\n";
    echo "  is_hotline:   " . ($c->is_hotline ? 'true' : 'false') . "\n";
    echo "\n";
}
