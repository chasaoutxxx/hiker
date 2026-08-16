<?php
require_once __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$request = \Illuminate\Http\Request::capture();
$response = $kernel->handle($request);

// Test validation manually
$validator = \Illuminate\Support\Facades\Validator::make([
    'package_id' => 1,
    'check_in_date' => date('Y-m-d', strtotime('+3 days')),
    'members' => [
        [
            'name' => 'Test',
            'nik' => '1234567890123456',
        ],
    ],
], [
    'package_id' => 'required|exists:packages,id',
    'check_in_date' => 'required|date|after_or_equal:today',
]);

echo "Passes: " . ($validator->passes() ? 'true' : 'false') . "\n";
echo "Errors:\n";
print_r($validator->errors()->all());
