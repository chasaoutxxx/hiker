<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Settings\Models\AdminContact;

// Set basecamp contacts (ID 1, 2) to NOT cs_online
$basecampIds = [1, 2];
foreach ($basecampIds as $id) {
    $c = AdminContact::find($id);
    if ($c) {
        $c->is_cs_online = false;
        $c->save();
        echo "{$c->label}: is_cs_online → false\n";
    }
}

echo "\n=== VERIFY ===\n";
$csContacts = AdminContact::where('is_cs_online', true)->get();
echo "CS Online contacts (" . $csContacts->count() . "):\n";
foreach ($csContacts as $c) {
    echo "  - {$c->label} ({$c->value})\n";
}
