<?php
// Quick debug script to render login page
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$request = Illuminate\Http\Request::capture();
try {
    $response = $kernel->handle($request);
    // Manually create a request to login route
    $loginRequest = Illuminate\Http\Request::create('/login', 'GET');
    $response = $kernel->handle($loginRequest);
    echo "Status: " . $response->getStatusCode() . "\n";
    $content = $response->getContent();
    // Check for key elements
    $checks = [
        'Selamat Datang',
        'form action',
        'method="POST"',
        'name="email"',
        'name="password"',
        'name="remember"',
        'csrf',
        'Masuk Sekarang',
        'Belum punya akun',
        'Daftar Sekarang',
    ];
    foreach ($checks as $check) {
        if (strpos($content, $check) !== false) {
            echo "  OK: found '$check'\n";
        } else {
            echo "  MISSING: '$check'\n";
        }
    }
    // Check for CSS class usage
    $cssChecks = [
        'bg-gradient-to-br',
        'from-gede-700',
        'via-emerald-900',
        'to-gede-600',
        'rounded-3xl',
        'from-teal-600',
        'to-emerald-600',
        'rounded-2xl',
    ];
    foreach ($cssChecks as $check) {
        if (strpos($content, $check) !== false) {
            echo "  CSS OK: '$check'\n";
        } else {
            echo "  CSS MISSING: '$check'\n";
        }
    }
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}
