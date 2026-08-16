<?php
// Quick check - render login view
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Clear compiled views
$files = glob($app->storagePath() . '/framework/views/*.php');
foreach ($files as $f) {
    if (basename($f) !== '.gitignore') {
        unlink($f);
    }
}
echo "Cleared " . count($files) . " compiled views\n";

try {
    $view = view('layouts.app');
    $content = $view->render();
    echo "Render OK, length: " . strlen($content) . "\n";
    
    // Check for @context
    $pos = strpos($content, 'JSON-LD');
    if ($pos !== false) {
        echo "JSON-LD section found at pos $pos\n";
        echo substr($content, $pos, 400) . "\n";
    } else {
        echo "JSON-LD section NOT found - searching for 'schema.org'\n";
        $pos2 = strpos($content, 'schema.org');
        if ($pos2 !== false) {
            echo substr($content, max(0, $pos2 - 100), 300) . "\n";
        } else {
            echo "schema.org NOT found\n";
        }
    }
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
