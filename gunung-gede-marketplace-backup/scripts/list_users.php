<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$users = App\Domain\Auth\Models\User::with('role')->get();
foreach ($users as $u) {
    echo $u->id . " | " . $u->name . " | " . ($u->role->name ?? 'none') . " | " . $u->email . "\n";
}
